<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * F9-F: jerarquía de red sobre equipment (PHASE-9-DESIGN-REVIEW §10, opción A).
     * parent_id self-FK nullable (router -> switch -> AP). El anti-ciclo se garantiza en
     * EquipmentTopologyService; en PostgreSQL se agrega además un CHECK que bloquea el
     * auto-vínculo directo (parent_id <> id) como defensa en profundidad.
     */
    public function up(): void
    {
        Schema::table('equipment', function (Blueprint $table) {
            $table->foreignId('parent_id')->nullable()->constrained('equipment')->nullOnDelete();
            $table->index('parent_id');
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE equipment ADD CONSTRAINT equipment_parent_id_check CHECK (parent_id IS NULL OR parent_id <> id)');
        }
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE equipment DROP CONSTRAINT IF EXISTS equipment_parent_id_check');
        }

        Schema::table('equipment', function (Blueprint $table) {
            $table->dropIndex(['parent_id']);
            $table->dropColumn('parent_id');
        });
    }
};
