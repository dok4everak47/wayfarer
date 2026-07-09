<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * SQLite cannot ALTER a column's CHECK constraint (the enum maps to a CHECK),
 * so we rebuild the `trips` table with the expanded status set that adds
 * 'exported' (set when a user downloads the .ics calendar — PRD §5.2).
 *
 * All row ids are preserved so foreign keys (planner_runs.trip_id,
 * trip_feedback.trip_id, itinerary_days.trip_id) stay valid.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('PRAGMA foreign_keys=OFF');

        Schema::create('trips_new', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('origin')->nullable();
            $table->string('destination')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('pace')->nullable();
            $table->json('constraints')->nullable();
            $table->enum('status', ['draft', 'reviewing', 'locked', 'exported'])->default('draft');
            $table->decimal('budget_total', 10, 2)->nullable();
            $table->string('currency', 8)->default('USD');
            $table->timestamps();
        });

        DB::statement(
            'INSERT INTO trips_new '
            . '(id, user_id, title, origin, destination, start_date, end_date, pace, '
            . 'constraints, status, budget_total, currency, created_at, updated_at) '
            . 'SELECT id, user_id, title, origin, destination, start_date, end_date, pace, '
            . 'constraints, status, budget_total, currency, created_at, updated_at '
            . 'FROM trips'
        );

        Schema::drop('trips');
        Schema::rename('trips_new', 'trips');

        DB::statement('PRAGMA foreign_keys=ON');
    }

    public function down(): void
    {
        DB::statement('PRAGMA foreign_keys=OFF');

        Schema::create('trips_old', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('origin')->nullable();
            $table->string('destination')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('pace')->nullable();
            $table->json('constraints')->nullable();
            $table->enum('status', ['draft', 'reviewing', 'locked'])->default('draft');
            $table->decimal('budget_total', 10, 2)->nullable();
            $table->string('currency', 8)->default('USD');
            $table->timestamps();
        });

        DB::statement(
            'INSERT INTO trips_old '
            . '(id, user_id, title, origin, destination, start_date, end_date, pace, '
            . 'constraints, status, budget_total, currency, created_at, updated_at) '
            . 'SELECT id, user_id, title, origin, destination, start_date, end_date, pace, '
            . 'constraints, status, budget_total, currency, created_at, updated_at '
            . 'FROM trips'
        );

        Schema::drop('trips');
        Schema::rename('trips_old', 'trips');

        DB::statement('PRAGMA foreign_keys=ON');
    }
};
