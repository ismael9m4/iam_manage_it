<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Programación temporal de un servicio (DOMAIN.md, Agenda).
        // La reasignación de especialista vive en service_assignments (D019), NO aquí.
        // Reprogramación = nuevo turno vinculado vía rescheduled_from_id (trazabilidad #21).
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at')->nullable();
            // STATE-MACHINES.md Appointment.status
            $table->string('status')->default('scheduled');
            $table->foreignId('rescheduled_from_id')->nullable()->constrained('appointments')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index('starts_at');
            $table->index('status');
            $table->index('service_id');
            $table->index('rescheduled_from_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
