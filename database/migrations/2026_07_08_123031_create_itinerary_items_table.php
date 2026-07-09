<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('itinerary_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('day_id')->constrained('itinerary_days')->cascadeOnDelete();
            $table->string('type'); // flight|hotel|poi|transit|meal|buffer
            $table->string('title');
            $table->json('meta')->nullable(); // lat/lon/price/booking_link/duration/note
            $table->time('start_at')->nullable();
            $table->unsignedInteger('duration_min')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('itinerary_items');
    }
};
