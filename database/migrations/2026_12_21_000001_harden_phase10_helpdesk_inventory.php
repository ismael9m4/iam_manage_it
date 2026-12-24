<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Fase 10 — endurecimiento (D091, D092, D095).
 *
 * 1. ULID públicos (anti-IDOR) en detecciones, dependencias e identidades de chat,
 *    con backfill de filas existentes. La PK interna no cambia.
 * 2. Índices para listados y reportes por estado/sede/fecha.
 * 3. PostgreSQL: triggers que impiden reescribir historial append-only
 *    (eventos de ticket, filas de baseline, detecciones identificadas y
 *    asignaciones/responsabilidades cerradas). Los borrados en cascada por FK
 *    (pg_trigger_depth() > 1) se permiten para no romper relaciones existentes.
 *
 * No modifica migraciones previas ni elimina datos.
 */
return new class extends Migration
{
    /** @var array<int, string> */
    private array $ulidTables = ['inventory_detections', 'dependencies', 'chat_identities'];

    public function up(): void
    {
        foreach ($this->ulidTables as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->char('ulid', 26)->nullable()->unique();
            });

            DB::table($table)->whereNull('ulid')->orderBy('id')->chunkById(500, function ($rows) use ($table) {
                foreach ($rows as $row) {
                    DB::table($table)->where('id', $row->id)->update(['ulid' => (string) Str::ulid()]);
                }
            });
        }

        Schema::table('tickets', function (Blueprint $table) {
            $table->index(['status', 'created_at']);
        });
        Schema::table('inventory_detections', function (Blueprint $table) {
            $table->index(['site_id', 'detected_at']);
            $table->index(['client_id', 'detected_at']);
        });
        Schema::table('services', function (Blueprint $table) {
            $table->index(['site_id', 'requested_at']);
        });
        Schema::table('equipment_responsibilities', function (Blueprint $table) {
            $table->index(['user_id', 'unassigned_at']);
        });

        if (Schema::getConnection()->getDriverName() !== 'pgsql') {
            return;
        }

        // Tipos cerrados de solicitud (D101). NOT VALID: no invalida filas previas.
        DB::statement("ALTER TABLE service_requests ADD CONSTRAINT service_requests_type_check CHECK (type IN ('new_asset','change','responsible','access')) NOT VALID");

        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION phase10_forbid_history_rewrite() RETURNS trigger AS $$
BEGIN
    IF TG_OP = 'DELETE' AND pg_trigger_depth() > 1 THEN
        RETURN OLD; -- borrado en cascada por FK
    END IF;
    RAISE EXCEPTION 'Registro histórico inmutable en %: no puede %', TG_TABLE_NAME, lower(TG_OP)
        USING ERRCODE = 'restrict_violation';
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER ticket_events_append_only
    BEFORE UPDATE OR DELETE ON ticket_events
    FOR EACH ROW EXECUTE FUNCTION phase10_forbid_history_rewrite();

CREATE TRIGGER inventory_baseline_equipment_append_only
    BEFORE UPDATE OR DELETE ON inventory_baseline_equipment
    FOR EACH ROW EXECUTE FUNCTION phase10_forbid_history_rewrite();

-- Detección: sólo se permite identificar (equipment_id NULL -> valor) una vez.
CREATE OR REPLACE FUNCTION phase10_guard_detection() RETURNS trigger AS $$
BEGIN
    IF pg_trigger_depth() > 1 THEN
        IF TG_OP = 'DELETE' THEN RETURN OLD; END IF;
        RETURN NEW; -- ON DELETE SET NULL del equipo
    END IF;
    IF TG_OP = 'DELETE' THEN
        RAISE EXCEPTION 'Las detecciones de inventario son append-only' USING ERRCODE = 'restrict_violation';
    END IF;
    IF NEW.source IS DISTINCT FROM OLD.source
        OR NEW.detected_at IS DISTINCT FROM OLD.detected_at
        OR NEW.raw_identifier IS DISTINCT FROM OLD.raw_identifier
        OR NEW.created_by IS DISTINCT FROM OLD.created_by
        OR NEW.site_id IS DISTINCT FROM OLD.site_id
        OR NEW.client_id IS DISTINCT FROM OLD.client_id
        OR NEW.note IS DISTINCT FROM OLD.note
        OR NEW.ulid IS DISTINCT FROM OLD.ulid
        OR (OLD.equipment_id IS NOT NULL AND NEW.equipment_id IS DISTINCT FROM OLD.equipment_id) THEN
        RAISE EXCEPTION 'Una detección identificada no puede reescribirse' USING ERRCODE = 'restrict_violation';
    END IF;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER inventory_detections_append_only
    BEFORE UPDATE OR DELETE ON inventory_detections
    FOR EACH ROW EXECUTE FUNCTION phase10_guard_detection();

-- Asignación / responsabilidad: sólo se puede CERRAR (unassigned_at NULL -> valor, reason).
CREATE OR REPLACE FUNCTION phase10_guard_assignment() RETURNS trigger AS $$
BEGIN
    IF pg_trigger_depth() > 1 THEN
        IF TG_OP = 'DELETE' THEN RETURN OLD; END IF;
        RETURN NEW;
    END IF;
    IF TG_OP = 'DELETE' THEN
        RAISE EXCEPTION 'El historial de responsables es append-only' USING ERRCODE = 'restrict_violation';
    END IF;
    IF OLD.unassigned_at IS NOT NULL
        OR NEW.user_id IS DISTINCT FROM OLD.user_id
        OR NEW.assigned_at IS DISTINCT FROM OLD.assigned_at
        OR NEW.assigned_by IS DISTINCT FROM OLD.assigned_by THEN
        RAISE EXCEPTION 'Una asignación cerrada o su titular no pueden reescribirse' USING ERRCODE = 'restrict_violation';
    END IF;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER ticket_assignments_append_only
    BEFORE UPDATE OR DELETE ON ticket_assignments
    FOR EACH ROW EXECUTE FUNCTION phase10_guard_assignment();

CREATE TRIGGER equipment_responsibilities_append_only
    BEFORE UPDATE OR DELETE ON equipment_responsibilities
    FOR EACH ROW EXECUTE FUNCTION phase10_guard_assignment();
SQL);
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::unprepared(<<<'SQL'
DROP TRIGGER IF EXISTS equipment_responsibilities_append_only ON equipment_responsibilities;
DROP TRIGGER IF EXISTS ticket_assignments_append_only ON ticket_assignments;
DROP TRIGGER IF EXISTS inventory_detections_append_only ON inventory_detections;
DROP TRIGGER IF EXISTS inventory_baseline_equipment_append_only ON inventory_baseline_equipment;
DROP TRIGGER IF EXISTS ticket_events_append_only ON ticket_events;
DROP FUNCTION IF EXISTS phase10_guard_assignment();
DROP FUNCTION IF EXISTS phase10_guard_detection();
DROP FUNCTION IF EXISTS phase10_forbid_history_rewrite();
ALTER TABLE service_requests DROP CONSTRAINT IF EXISTS service_requests_type_check;
SQL);
        }

        Schema::table('equipment_responsibilities', fn (Blueprint $t) => $t->dropIndex(['user_id', 'unassigned_at']));
        Schema::table('services', fn (Blueprint $t) => $t->dropIndex(['site_id', 'requested_at']));
        Schema::table('inventory_detections', function (Blueprint $t) {
            $t->dropIndex(['client_id', 'detected_at']);
            $t->dropIndex(['site_id', 'detected_at']);
        });
        Schema::table('tickets', fn (Blueprint $t) => $t->dropIndex(['status', 'created_at']));

        foreach (array_reverse($this->ulidTables) as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->dropUnique(['ulid']);
                $blueprint->dropColumn('ulid');
            });
        }
    }
};
