<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * WHY tinyInteger for day_of_week (not an enum):
 * PHP's Carbon/DateTime uses 0–6 (Sunday–Saturday) natively.
 * Using an integer lets us query "schedules for today" with
 * WHERE day_of_week = DAYOFWEEK(NOW()) - 1 without string comparison.
 *
 * WHY time type for start_time / end_time (not datetime):
 * Schedules repeat weekly. We only need the time component, not a specific
 * calendar date. Using time avoids timezone edge-case bugs that arise
 * when storing recurring slots as full datetimes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctor_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')
                  ->constrained()
                  ->cascadeOnDelete();   // If a doctor is hard-deleted (edge case), remove their schedules
            $table->tinyInteger('day_of_week');   // 0=Sunday, 6=Saturday
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedSmallInteger('quota')->default(20);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            // Enforce: a doctor can only have one schedule per day
            $table->unique(['doctor_id', 'day_of_week']);
            $table->index(['day_of_week', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_schedules');
    }
};