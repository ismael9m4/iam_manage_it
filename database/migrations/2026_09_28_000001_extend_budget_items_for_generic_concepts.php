<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Corrección POST-F9 #1: presupuestos con conceptos NO-equipos.
 *
 * Contexto: los items de presupuesto ya soportaban líneas sin equipo (la tabla
 * budget_items nunca tuvo equipment_id; el equipo vivía solo a nivel cabecera,
 * budgets.equipment_id nullable). Esta migración formaliza el concepto genérico:
 *  - equipment_id por línea (opcional, nullOnDelete): un item puede referenciar un
 *    equipo afectado distinto del de cabecera, o ninguno (descripción libre).
 *  - currency por línea (NULL = hereda la moneda del presupuesto, DECISIONS P4).
 *  - scheduled_date / duration_minutes opcionales, para conceptos "fecha o duración".
 * Los items siguen siendo SNAPSHOT inmutables (#29); nada de esto se re-calcula.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('budget_items', function (Blueprint $table) {
            $table->foreignId('equipment_id')->nullable()
                ->constrained('equipment')->nullOnDelete()
                ->after('spare_part_id');
            $table->char('currency', 3)->nullable()->after('description');
            $table->date('scheduled_date')->nullable()->after('currency');
            $table->unsignedInteger('duration_minutes')->nullable()->after('scheduled_date');

            $table->index('equipment_id');
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE budget_items ADD CONSTRAINT budget_items_duration_minutes_check CHECK (duration_minutes IS NULL OR duration_minutes >= 0)');
        }
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE budget_items DROP CONSTRAINT IF EXISTS budget_items_duration_minutes_check');
        }

        Schema::table('budget_items', function (Blueprint $table) {
            $table->dropIndex(['budget_items_equipment_id_index']);
            $table->dropConstrainedForeignId('equipment_id');
            $table->dropColumn(['currency', 'scheduled_date', 'duration_minutes']);
        });
    }
};
