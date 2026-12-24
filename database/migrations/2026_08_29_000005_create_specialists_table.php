<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Profesional/técnico del módulo Specialists (DOMAIN.md).
        // user_id opcional 0..1 -> users (vínculo a usuario del sistema).
        Schema::create('specialists', function (Blueprint $table) {
            $table->id();
            $table->char('ulid', 26)->nullable()->unique();

            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('dni')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('mobile')->nullable();
            $table->string('address')->nullable();
            $table->string('specialty')->nullable();
            // DATABASE.md: professional_type(technician|engineer|medical|installer|remote_support|other)
            $table->string('professional_type')->default('technician');
            $table->string('status')->default('active');
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();

            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('dni');
            $table->index('email');
            $table->index('last_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('specialists');
    }
};
