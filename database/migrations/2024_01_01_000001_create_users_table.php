<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * WHY status enum vs boolean is_active:
 * Three states exist (active, inactive, suspended) with distinct meanings:
 *   active    = can log in, full access
 *   inactive  = gracefully disabled (e.g. left the hospital)
 *   suspended = disabled pending review (e.g. credential issue)
 * A boolean can't express the suspended state without a second column.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->enum('status', ['active', 'inactive', 'suspended'])->default('active');
            $table->timestamp('email_verified_at')->nullable();
            $table->rememberToken();
            $table->timestamps();

            // Index for login lookup
            $table->index('email');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};