<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Orden/intervención técnica (OS-000001, D017).
        // NOTA: services.case_id (Cases) se omite en Fase 4 (módulo Cases es fase posterior,
        // PHASE-4-SERVICE-DESIGN-REVIEW §18) para no añadir columnas sin consumidor.
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->char('ulid', 26)->nullable()->unique();
            // Código legible único OS-000001 vía document_sequences (D017), nunca se reutiliza.
            $table->string('number')->unique();
            $table->foreignId('client_id')->constrained('clients')->restrictOnDelete();
            $table->foreignId('affiliation_id')->nullable()->constrained('affiliations')->nullOnDelete();

            // DATABASE.md: service_type(home|remote|laboratory|internal|preventive|corrective|
            // installation|survey|other); priority(low|normal|high|urgent)
            $table->string('service_type')->default('corrective');
            $table->string('priority')->default('normal');
            // STATE-MACHINES.md Service.status
            $table->string('status')->default('pending');

            $table->dateTime('requested_at');
            $table->date('scheduled_date')->nullable();
            $table->time('scheduled_time')->nullable();

            $table->text('problem_description')->nullable();
            $table->text('diagnosis')->nullable();
            $table->text('work_performed')->nullable();
            $table->unsignedInteger('time_spent_minutes')->nullable();
            $table->dateTime('finished_at')->nullable();

            // Campo remoto (#20, DATABASE.md): herramienta/identificador/duración de soporte remoto.
            $table->string('remote_tool')->nullable();
            $table->string('remote_id')->nullable();
            $table->unsignedInteger('remote_duration_minutes')->nullable();

            // Domicilio puntual del servicio (independiente del cliente).
            $table->string('visit_address')->nullable();
            // Resumen editable para historial (#96/#98), obligatorio al cerrar.
            $table->text('summary_for_history')->nullable();
            $table->string('final_condition')->nullable();
            $table->text('observations')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('client_id');
            $table->index('status');
            $table->index('scheduled_date');
            $table->index('service_type');
            $table->index('priority');
        });

        // Equipos afectados por el servicio (N:M controlada).
        Schema::create('service_equipment', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
            $table->foreignId('equipment_id')->constrained('equipment')->restrictOnDelete();

            $table->unique(['service_id', 'equipment_id']);
            $table->index('equipment_id');
        });

        // Fuente de verdad del especialista vigente (D019): APPEND-ONLY.
        // services NO duplica specialist_id. El especialista actual = fila con unassigned_at IS NULL.
        Schema::create('service_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
            $table->foreignId('specialist_id')->constrained('specialists')->restrictOnDelete();
            $table->foreignId('assigned_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('assigned_at')->useCurrent();
            $table->timestamp('unassigned_at')->nullable();
            $table->string('reason')->nullable();

            // Índice parcial: el especialista vigente (D019).
            $table->index('specialist_id');
            $table->index('service_id');
            $table->index(['service_id', 'unassigned_at']);
        });

        // Historial de cambios del servicio (#19), APPEND-ONLY.
        Schema::create('service_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
            $table->string('event_type');
            $table->string('from_value')->nullable();
            $table->string('to_value')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->jsonb('data')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('service_id');
            $table->index('event_type');
        });

        // Catálogo de acciones técnicas estandarizadas (#97), seed inicial.
        Schema::create('technical_actions', function (Blueprint $table) {
            $table->id();
            // DATABASE.md: category(software|hardware|maintenance|network|survey|other)
            $table->string('category');
            $table->string('name');
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->unique(['category', 'name']);
            $table->index('category');
        });

        // Acciones realizadas en el servicio (catálogo o personalizada).
        Schema::create('service_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
            $table->foreignId('technical_action_id')->nullable()->constrained('technical_actions')->nullOnDelete();
            $table->string('custom_label')->nullable();
            $table->text('notes')->nullable();

            // Al menos una referencia (catálogo o texto libre), nunca ambas vacías.
            $table->index('service_id');
        });

        Schema::table('service_actions', function (Blueprint $table) {
            $table->index('technical_action_id');
        });

        // Integridad a nivel BD (PostgreSQL; suite de integración). SQLite no soporta
        // ADD CONSTRAINT ni índices parciales; la validación se cubre en app y en la suite PG.
        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE service_actions ADD CONSTRAINT service_actions_reference_check CHECK (technical_action_id IS NOT NULL OR custom_label IS NOT NULL)');
            // D019: a lo sumo UN especialista vigente por servicio (fuente de verdad).
            DB::statement('CREATE UNIQUE INDEX service_assignments_vigente_unique ON service_assignments (service_id) WHERE unassigned_at IS NULL');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('service_actions');
        Schema::dropIfExists('technical_actions');
        Schema::dropIfExists('service_events');
        Schema::dropIfExists('service_assignments');
        Schema::dropIfExists('service_equipment');
        Schema::dropIfExists('services');
    }
};
