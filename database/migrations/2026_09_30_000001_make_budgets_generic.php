<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Corrección POST-F9 UI + Budgets (bloque cierre): presupuesto GENÉRICO.
 *
 * - budgets.client_id pasa a NULLABLE: un presupuesto puede no estar atado a un
 *   cliente registrado (presupuesto para cualquier trabajo/producto/servicio).
 * - Nuevo budgets.client_name (texto libre del destinatario) cuando NO existe un
 *   cliente seleccionado. Mutuamente excluyentes con client_id (CLIENT-AUDIT Dxx).
 * - PG: CHECK "al menos uno de client_id | client_name". Datos históricos intactos:
 *   todas las filas existentes tienen client_id NOT NULL, así que el CHECK se cumple.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('budgets', function (Blueprint $table) {
            $table->string('client_name')->nullable()->after('client_id');
        });

        Schema::table('budgets', function (Blueprint $table) {
            $table->foreignId('client_id')->nullable()->change();
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE budgets ADD CONSTRAINT budgets_client_or_name_check CHECK (client_id IS NOT NULL OR client_name IS NOT NULL)');
        }
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE budgets DROP CONSTRAINT IF EXISTS budgets_client_or_name_check');
        }

        Schema::table('budgets', function (Blueprint $table) {
            $table->dropColumn('client_name');
            $table->foreignId('client_id')->change();
        });
    }
};
