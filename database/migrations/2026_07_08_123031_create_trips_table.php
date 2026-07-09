<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trips', function (Blueprint $table) {
            $table->id();
            // Phase 0 is single-user (no auth): user_id is nullable for forward-compat.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->json('constraints')->nullable(); // parsed structured request
            $table->enum('status', ['draft', 'reviewing', 'locked'])->default('draft');
            $table->decimal('budget_total', 10, 2)->nullable();
            $table->string('currency', 8)->default('USD');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trips');
    }
};
