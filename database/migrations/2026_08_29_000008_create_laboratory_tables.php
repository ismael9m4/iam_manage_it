<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Orden de ingreso al laboratorio (LAB-000001, D017). D011 CERRADA:
        // laboratorio_entries + laboratory_entry_equipment (N:M) + items por equipo.
        Schema::create('laboratory_entries', function (Blueprint $table) {
            $table->id();
            $table->char('ulid', 26)->nullable()->unique();
            // Código legible único LAB-000001 vía document_sequences (D017), nunca se reutiliza.
            $table->string('number')->unique();
            $table->foreignId('client_id')->constrained('clients')->restrictOnDelete();

            // STATE-MACHINES.md LaboratoryEntry.status (D021)
            $table->string('status')->default('open');

            $table->text('problem_report')->nullable();
            $table->text('intake_notes')->nullable();
            $table->dateTime('entry_datetime');
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();

            // Egreso (#26): fecha, técnico responsable, diagnóstico, trabajo, estado final.
            $table->dateTime('exit_datetime')->nullable();
            $table->foreignId('exit_technician')->nullable()->constrained('specialists')->nullOnDelete();
            $table->text('diagnosis')->nullable();
            $table->text('work_performed')->nullable();
            $table->string('final_condition')->nullable();
            $table->text('exit_notes')->nullable();

            // Comprobante de ingreso imprimible en estado >= open (#25); PDF diferido (Fase 6/8).
            $table->dateTime('receipt_printed_at')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('client_id');
            $table->index('status');
        });

        // Puente entrada<->equipo (N:M controlada, D011): condición física in/out por equipo.
        Schema::create('laboratory_entry_equipment', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laboratory_entry_id')->constrained('laboratory_entries')->cascadeOnDelete();
            $table->foreignId('equipment_id')->constrained('equipment')->restrictOnDelete();
            $table->text('condition_in');
            $table->text('condition_out')->nullable();
            $table->text('observations')->nullable();

            $table->unique(['laboratory_entry_id', 'equipment_id']);
            $table->index('equipment_id');
        });

        // Accesorios entregados, ligados al equipo concreto (D011); verificación al egreso (#26).
        Schema::create('laboratory_entry_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laboratory_entry_equipment_id')->constrained('laboratory_entry_equipment')->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('quantity')->default(1);
            $table->string('condition')->nullable();
            $table->dateTime('returned_at')->nullable();

            $table->index('laboratory_entry_equipment_id');
        });

        // Historial de estados del ingreso, APPEND-ONLY (D016).
        Schema::create('laboratory_entry_status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entry_id')->constrained('laboratory_entries')->cascadeOnDelete();
            $table->string('from_status');
            $table->string('to_status');
            $table->text('reason')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index('entry_id');
            $table->index('to_status');
        });

        // Credenciales POR EQUIPO (D011): cifradas en reposo (Laravel encrypted cast).
        // Jamás en logs, QR, listados, exportaciones ni API pública (SECURITY.md).
        Schema::create('laboratory_credentials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_id')->constrained('equipment')->cascadeOnDelete();
            $table->string('label');
            $table->text('username_encrypted')->nullable();
            $table->text('secret_encrypted');
            $table->text('notes_encrypted')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('equipment_id');
        });

        // Integridad a nivel BD (PostgreSQL; suite de integración). SQLite no soporta
        // ADD CONSTRAINT; la validación se cubre en app y en la suite PG.
        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            // Cantidad de accesorios siempre > 0 (DATABASE.md CHECK(>0)).
            DB::statement('ALTER TABLE laboratory_entry_items ADD CONSTRAINT laboratory_entry_items_quantity_check CHECK (quantity > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('laboratory_credentials');
        Schema::dropIfExists('laboratory_entry_status_history');
        Schema::dropIfExists('laboratory_entry_items');
        Schema::dropIfExists('laboratory_entry_equipment');
        Schema::dropIfExists('laboratory_entries');
    }
};
