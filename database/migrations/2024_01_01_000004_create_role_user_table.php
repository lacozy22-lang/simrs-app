<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * WHY timestamps on pivot:
 * We want to know when a role was assigned to a user (audit trail).
 * Laravel's withTimestamps() on the relationship handles this automatically.
 *
 * WHY composite PK instead of surrogate id:
 * A (user_id, role_id) pair must be unique. A composite PK enforces this
 * at the database level and doubles as the most common query index
 * (lookup all roles for user X).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('role_user', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['user_id', 'role_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('role_user');
    }
};