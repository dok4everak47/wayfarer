<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Long-term preference memory table. Schema is created in Phase 0 for
        // forward-compatibility, but the agent loop does NOT read/write it yet
        // (long-term preference memory is explicitly out of Phase 0 scope).
        Schema::create('user_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->json('likes')->nullable();    // museums/hiking/food...
            $table->json('dislikes')->nullable(); // red-eye flights/queues...
            $table->string('pace')->default('balanced');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_preferences');
    }
};
