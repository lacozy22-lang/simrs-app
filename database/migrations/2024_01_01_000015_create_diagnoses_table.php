<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('diagnoses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medical_record_id')
                  ->constrained()
                  ->cascadeOnDelete();              // Diagnoses are part of the record; they go with it

            $table->string('icd10_code', 10);      // e.g. "J06.9"
            $table->string('icd10_description');   // Snapshot of description at time of recording
            $table->enum('diagnosis_type', ['primary', 'secondary', 'complication'])
                  ->default('primary');
            $table->timestamps();

            // Epidemiological reporting: "how many J06.9 this month?"
            $table->index('icd10_code');
            $table->index('medical_record_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('diagnoses');
    }
};