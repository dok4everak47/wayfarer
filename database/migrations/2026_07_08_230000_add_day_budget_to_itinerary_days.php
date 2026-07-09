<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('itinerary_days', function (Blueprint $table) {
            // Per-day budget split (PRD §7 "预算拆分"). Null until the agent
            // assigns one (or it is derived from the trip total / day count).
            $table->decimal('day_budget', 10, 2)->nullable()->after('date');
        });
    }

    public function down(): void
    {
        Schema::table('itinerary_days', function (Blueprint $table) {
            $table->dropColumn('day_budget');
        });
    }
};
