<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * F9-B: address_country queda nullable para respetar el dominio (país opcional según §6)
     * y eliminar SQLSTATE[23502] → 502 cuando el formulario envía país vacío.
     * PG conserva DEFAULT 'AR' (aplica solo a inserciones que omiten la columna);
     * el formulario con campo vacío ahora persiste NULL sin error.
     * No existe ningún NULL previo (columna era NOT NULL), por lo que no hay backfill.
     */
    public function up(): void
    {
        // Conservar DEFAULT 'AR' explícitamente: change() en SQLite reconstruye la tabla
        // y sin re-specify pierde el default (no afecta el fix: '' explícito -> null ok).
        Schema::table('clients', function (Blueprint $table) {
            $table->string('address_country', 2)->nullable()->default('AR')->change();
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('address_country', 2)->default('AR')->nullable(false)->change();
        });
    }
};
