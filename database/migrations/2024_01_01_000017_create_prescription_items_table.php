<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prescription_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prescription_id')
                  ->constrained()
                  ->cascadeOnDelete();
            $table->string('medicine_name');           // Free text in Phase 2; FK to medicines in a future phase
            $table->string('dosage', 50);              // "500mg"
            $table->string('frequency', 50);           // "3x1 tab" — Indonesian standard notation
            $table->unsignedSmallInteger('quantity');  // Total units to dispense
            $table->text('instructions')->nullable();  // "After meals, with a full glass of water"
            $table->timestamps();

            $table->index('prescription_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prescription_items');
    }
};