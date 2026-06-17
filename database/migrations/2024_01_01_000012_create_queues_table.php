<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * WHY queue_number has a unique constraint:
 * On any given day, queue numbers within a polyclinic must be unique
 * (the full format includes the date). The unique constraint is on the
 * column globally; the application-level GeneratesCode trait scopes the
 * sequence to the polyclinic+date combination, so uniqueness is preserved.
 *
 * WHY called_at / served_at instead of just updated_at:
 * updated_at changes on every save (e.g. when a note is added).
 * called_at and served_at are immutable business events that should
 * never be overwritten — they form the basis for wait-time KPI reporting.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('queues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('doctor_schedule_id')->constrained()->restrictOnDelete();
            $table->foreignId('polyclinic_id')->constrained()->restrictOnDelete();
            $table->string('queue_number', 30)->unique();
            $table->date('queue_date');
            $table->enum('status', ['waiting', 'called', 'serving', 'done', 'skipped', 'cancelled'])
                  ->default('waiting');
            $table->timestamp('called_at')->nullable();
            $table->timestamp('served_at')->nullable();
            $table->timestamps();

            // Queue monitoring screen: today's queues by polyclinic, ordered by status
            $table->index(['queue_date', 'status']);
            $table->index(['polyclinic_id', 'queue_date']);
            $table->index(['patient_id', 'queue_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('queues');
    }
};