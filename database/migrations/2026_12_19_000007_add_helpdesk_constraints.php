<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Integridad en base de datos además de la aplicación (Fase 10).
 * En SQLite (suite Feature) se refuerza en servicios; aquí sólo lo que PG soporta.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            // A lo sumo UN responsable vigente por ticket / por equipo.
            DB::statement('CREATE UNIQUE INDEX ticket_assignments_vigente_unique ON ticket_assignments (ticket_id) WHERE unassigned_at IS NULL');
            DB::statement('CREATE UNIQUE INDEX equipment_responsibilities_vigente_unique ON equipment_responsibilities (equipment_id) WHERE unassigned_at IS NULL');

            DB::statement("ALTER TABLE tickets ADD CONSTRAINT tickets_source_check CHECK (source IN ('manual','import','scan','google_chat'))");
            DB::statement("ALTER TABLE inventory_detections ADD CONSTRAINT inventory_detections_source_check CHECK (source IN ('manual','import','scan','google_chat'))");
            DB::statement("ALTER TABLE change_requests ADD CONSTRAINT change_requests_risk_check CHECK (risk IN ('low','medium','high'))");
        }

        Schema::table('tickets', function (Blueprint $table) {
            $table->index(['sla_due_at', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropIndex(['sla_due_at', 'status']);
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE change_requests DROP CONSTRAINT IF EXISTS change_requests_risk_check');
            DB::statement('ALTER TABLE inventory_detections DROP CONSTRAINT IF EXISTS inventory_detections_source_check');
            DB::statement('ALTER TABLE tickets DROP CONSTRAINT IF EXISTS tickets_source_check');
            DB::statement('DROP INDEX IF EXISTS equipment_responsibilities_vigente_unique');
            DB::statement('DROP INDEX IF EXISTS ticket_assignments_vigente_unique');
        }
    }
};
