<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * F9-D: has_mobility (true = el técnico tiene movilidad propia).
     * Campo boolean separado de `mobile` (teléfono). Default false para registros existentes;
     * compatible SQLite y PostgreSQL. Sin backfill necesario.
     */
    public function up(): void
    {
        Schema::table('specialists', function (Blueprint $table) {
            $table->boolean('has_mobility')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('specialists', function (Blueprint $table) {
            $table->dropColumn('has_mobility');
        });
    }
};
