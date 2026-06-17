<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * WHY softDeletes:
 * A doctor who leaves the hospital must not be hard-deleted — their FK
 * appears on visits and medical_records that must remain auditable.
 * SoftDeletes adds deleted_at; deleted doctors are excluded from normal
 * queries but remain accessible for historical record display.
 *
 * WHY str_number (nullable):
 * New doctors may be onboarded before their STR is confirmed.
 * The field must still be present for compliance reporting.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                  ->unique()                           // one user ↔ one doctor profile
                  ->constrained()
                  ->cascadeOnDelete();
            $table->foreignId('specialization_id')
                  ->constrained()
                  ->restrictOnDelete();               // Can't delete a specialization that has doctors
            $table->foreignId('polyclinic_id')
                  ->constrained()
                  ->restrictOnDelete();
            $table->string('employee_number')->unique();
            $table->string('str_number')->nullable(); // Surat Tanda Registrasi
            $table->string('phone', 20)->nullable();
            $table->text('bio')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index('polyclinic_id');
            $table->index('specialization_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctors');
    }
};