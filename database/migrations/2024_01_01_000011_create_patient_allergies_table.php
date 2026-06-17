<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_allergies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')
                  ->constrained()
                  ->cascadeOnDelete();   // Allergies are owned by the patient; if soft-delete ever becomes hard-delete, allergies go too
            $table->string('allergen');                                        // Free text: "Penicillin", "Shellfish"
            $table->string('reaction')->nullable();                            // "Rash, difficulty breathing"
            $table->enum('severity', ['mild', 'moderate', 'severe'])->default('mild');
            $table->timestamps();

            $table->index('patient_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_allergies');
    }
};