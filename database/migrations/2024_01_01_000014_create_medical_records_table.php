<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * WHY text (not string) for SOAP fields:
 * Medical notes can be long — a full clinical assessment may be several
 * paragraphs. VARCHAR(255) would be silently truncated in some MySQL modes.
 * TEXT gives up to 65,535 bytes, which is sufficient for any clinical note.
 *
 * WHY decimal for vitals (not float):
 * FLOAT has precision issues in MySQL (0.1 + 0.2 ≠ 0.3).
 * For vital signs used in displays and printed records, decimal(5,1)
 * gives exact rounding to one decimal place — e.g. "36.5°C" not "36.4999".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medical_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visit_id')
                  ->unique()                             // exactly one record per visit
                  ->constrained()
                  ->restrictOnDelete();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('doctor_id')->constrained()->restrictOnDelete();

            // SOAP fields
            $table->text('subjective');                 // Chief complaint in patient's words
            $table->text('objective');                  // Examination findings
            $table->text('assessment');                 // Clinical reasoning / impression
            $table->text('plan');                       // Treatment plan, referrals

            // Vital signs — decimal(5,1) = up to 9999.9
            $table->decimal('systolic',    5, 1)->nullable();   // mmHg
            $table->decimal('diastolic',   5, 1)->nullable();   // mmHg
            $table->decimal('temperature', 4, 1)->nullable();   // °C
            $table->decimal('weight',      5, 1)->nullable();   // kg
            $table->decimal('height',      5, 1)->nullable();   // cm

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('patient_id');
            $table->index('doctor_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medical_records');
    }
};