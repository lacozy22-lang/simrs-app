<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * WHY created_by / updated_by are nullable:
 * The first admin is created via seeder before any auth session exists.
 * Nullable prevents constraint violations during initial seeding while
 * still capturing the audit trail for all subsequent operations.
 *
 * WHY nik is unique but nullable is NOT set:
 * Indonesian law requires every patient to have a NIK for BPJS and
 * insurance processing. We do not make it nullable to enforce data quality,
 * but the validator in the FormRequest will handle edge cases for foreigners
 * who may use passport numbers in this field.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->string('medical_record_number', 20)->unique(); // RM-2024-000001
            $table->string('nik', 16)->unique();
            $table->string('name');
            $table->enum('gender', ['male', 'female']);
            $table->date('date_of_birth');
            $table->string('blood_type', 5)->nullable();  // A, B, AB, O, A+, B- etc.
            $table->string('phone', 20)->nullable();
            $table->text('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('province', 100)->nullable();
            $table->enum('patient_type', ['general', 'bpjs', 'insurance'])->default('general');
            $table->string('insurance_number', 50)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();

            // Most common search paths
            $table->index('name');
            $table->index('nik');
            $table->index('medical_record_number');
            $table->index('patient_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patients');
    }
};