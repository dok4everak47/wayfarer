<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Explicit planning fields (PRD trip_plans) so admin queries + data
        // consistency checks don't have to dig into the constraints JSON.
        Schema::table('trips', function (Blueprint $table) {
            $table->string('origin')->nullable()->after('title');
            $table->string('destination')->nullable()->after('origin');
            $table->date('start_date')->nullable()->after('destination');
            $table->date('end_date')->nullable()->after('start_date');
            $table->string('pace')->nullable()->after('end_date');
        });

        // planner_runs: one row per planning task (PRD §6). Drives failure
        // retry + admin stats (success rate, avg latency, failed tasks).
        Schema::create('planner_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->nullable()->constrained('trips')->nullOnDelete();
            $table->string('provider')->nullable();
            $table->integer('latency_ms')->nullable();
            $table->string('status'); // pending|generating|success|failed
            $table->text('error_message')->nullable();
            $table->timestamps();
        });

        // trip_feedback: user ratings/comments (PRD §6).
        Schema::create('trip_feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->nullable()->constrained('trips')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('score')->nullable(); // 1-5
            $table->text('comment')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trip_feedback');
        Schema::dropIfExists('planner_runs');
        Schema::table('trips', function (Blueprint $table) {
            $table->dropColumn(['origin', 'destination', 'start_date', 'end_date', 'pace']);
        });
    }
};
