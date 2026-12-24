<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 8 — Índices de reportes/búsqueda (#31/#32/#35) y paneles agregados (#87).
 * Solo agrega índices sobre columnas ya existentes (sin tocar esquema ni datos).
 * NOTA: `cases` no existe aún como tabla (módulo posterior) y `type`/`service_type`/
 * `status`/`budgets.issue_date|valid_until` ya están indexados desde sus migraciones.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Finanzas (#87 / reporte financiero).
        Schema::table('financial_movements', function (Blueprint $table) {
            $table->index('due_date', 'idx_fm_due_date');
            $table->index('occurred_at', 'idx_fm_occurred_at');
        });

        // Clientes: financial_status consultado en reportes y búsqueda global.
        Schema::table('clients', function (Blueprint $table) {
            $table->index('financial_status', 'idx_clients_financial_status');
        });

        // Servicios: reporte por cierre (service_type ya indexado en su migración).
        Schema::table('services', function (Blueprint $table) {
            $table->index('finished_at', 'idx_services_finished_at');
        });

        // Equipos: reporte por propietario+tipo en un solo acceso.
        Schema::table('equipment', function (Blueprint $table) {
            $table->index(['owner_client_id', 'equipment_type_id'], 'idx_equipment_owner_type');
        });

        // Laboratorio: reporte agrupado por fecha de entrada.
        Schema::table('laboratory_entries', function (Blueprint $table) {
            $table->index('entry_datetime', 'idx_lab_entry_datetime');
        });
    }

    public function down(): void
    {
        Schema::table('financial_movements', function (Blueprint $table) {
            $table->dropIndex('idx_fm_due_date');
            $table->dropIndex('idx_fm_occurred_at');
        });

        Schema::table('clients', function (Blueprint $table) {
            $table->dropIndex('idx_clients_financial_status');
        });

        Schema::table('services', function (Blueprint $table) {
            $table->dropIndex('idx_services_finished_at');
        });

        Schema::table('equipment', function (Blueprint $table) {
            $table->dropIndex('idx_equipment_owner_type');
        });

        Schema::table('laboratory_entries', function (Blueprint $table) {
            $table->dropIndex('idx_lab_entry_datetime');
        });
    }
};
