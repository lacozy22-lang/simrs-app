<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * WHY service_fee is decimal(10, 2) not integer:
 * Indonesian rupiah prices for clinic fees are whole numbers in practice,
 * but using decimal(10,2) keeps the schema correct for a financial column
 * and avoids painful migrations if the system later needs to handle cents
 * or different currencies.
 *
 * WHY patient_id and doctor_id are duplicated from queue → doctor_schedule → doctor:
 * See Visit model docblock — performance justified denormalization.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('queue_id')
                  ->unique()                           // one visit per queue
                  ->constrained()
                  ->restrictOnDelete();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('doctor_id')->constrained()->restrictOnDelete();
            $table->foreignId('polyclinic_id')->constrained()->restrictOnDelete();
            $table->date('visit_date');
            $table->enum('status', ['in_progress', 'completed', 'cancelled'])->default('in_progress');
            $table->decimal('service_fee', 10, 2)->nullable();
            $table->timestamps();

            // Dashboard: today's visits per doctor / per polyclinic
            $table->index(['visit_date', 'status']);
            $table->index(['patient_id', 'visit_date']);
            $table->index(['doctor_id', 'visit_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visits');
    }
};