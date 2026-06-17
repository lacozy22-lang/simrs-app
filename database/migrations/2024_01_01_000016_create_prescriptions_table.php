<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prescriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medical_record_id')
                  ->unique()                        // one prescription per medical record
                  ->constrained()
                  ->cascadeOnDelete();
            $table->foreignId('doctor_id')
                  ->constrained()
                  ->restrictOnDelete();
            $table->string('prescription_number', 30)->unique(); // RX-20241201-0001
            $table->enum('status', ['pending', 'dispensed', 'cancelled'])->default('pending');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prescriptions');
    }
};