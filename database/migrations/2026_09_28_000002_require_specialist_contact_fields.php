<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * POST-F9 #6: datos de contacto mínimos del técnico.
     * - first_name pasa a ser obligatorio (antes nullable a nivel BD).
     * - Al menos UNO de phone/mobile debe existir (CHECK reforzado en PostgreSQL;
     *   SQLite no admite ADD CONSTRAINT por ALTER, se protege por request de aplicación).
     */
    public function up(): void
    {
        // Backfill defensivo de filas previas sin first_name (no se destruye información).
        $nullFirstNames = DB::table('specialists')->whereNull('first_name')->count();

        DB::table('specialists')
            ->whereNull('first_name')
            ->orderBy('id')
            ->limit($nullFirstNames)
            ->update([
                'first_name' => 'Sin nombre',
            ]);

        Schema::table('specialists', function (Blueprint $table) {
            $table->string('first_name')->nullable(false)->change();
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE specialists ADD CONSTRAINT specialists_contact_check CHECK (phone IS NOT NULL OR mobile IS NOT NULL)');
        }
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE specialists DROP CONSTRAINT IF EXISTS specialists_contact_check');
        }

        Schema::table('specialists', function (Blueprint $table) {
            $table->string('first_name')->nullable()->change();
        });
    }
};
