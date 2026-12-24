<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 10: cobertura de inventario (D077/D078), responsables por activo (D079),
 * inventario inicial (D080) y mapa de dependencias (D081).
 * Todas las tablas de historial son APPEND-ONLY a nivel de aplicación.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Un activo detectado puede no estar identificado aún (equipment_id NULL).
        Schema::create('inventory_detections', function (Blueprint $table) {
            $table->id();
            $table->string('source')->default('manual');
            $table->timestamp('detected_at')->useCurrent();
            $table->string('raw_identifier')->nullable();
            $table->foreignId('equipment_id')->nullable()->constrained('equipment')->nullOnDelete();
            $table->foreignId('site_id')->nullable()->constrained('sites')->nullOnDelete();
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->text('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['detected_at', 'equipment_id']);
            $table->index('site_id');
            $table->index('client_id');
        });

        // Responsable vigente = fila con unassigned_at IS NULL (patrón D019).
        Schema::create('equipment_responsibilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_id')->constrained('equipment')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('assigned_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('assigned_at')->useCurrent();
            $table->timestamp('unassigned_at')->nullable();
            $table->string('reason')->nullable();

            $table->index(['equipment_id', 'unassigned_at']);
            $table->index('user_id');
        });

        Schema::create('inventory_baselines', function (Blueprint $table) {
            $table->id();
            $table->char('month', 7);
            $table->string('site_key')->default('global');
            $table->foreignId('site_id')->nullable()->constrained('sites')->nullOnDelete();
            $table->jsonb('summary')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['month', 'site_key']);
        });

        Schema::create('inventory_baseline_equipment', function (Blueprint $table) {
            $table->id();
            $table->foreignId('baseline_id')->constrained('inventory_baselines')->cascadeOnDelete();
            $table->foreignId('equipment_id')->constrained('equipment')->restrictOnDelete();
            $table->jsonb('snapshot')->nullable();
            $table->timestamps();

            $table->unique(['baseline_id', 'equipment_id']);
        });

        Schema::create('dependencies', function (Blueprint $table) {
            $table->id();
            $table->string('source_type');
            $table->unsignedBigInteger('source_id');
            $table->string('target_type');
            $table->unsignedBigInteger('target_id');
            $table->string('kind')->default('depends_on');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['source_type', 'source_id']);
            $table->index(['target_type', 'target_id']);
            $table->unique(['source_type', 'source_id', 'target_type', 'target_id', 'kind'], 'dependencies_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dependencies');
        Schema::dropIfExists('inventory_baseline_equipment');
        Schema::dropIfExists('inventory_baselines');
        Schema::dropIfExists('equipment_responsibilities');
        Schema::dropIfExists('inventory_detections');
    }
};
