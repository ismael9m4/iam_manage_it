<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('affiliations', function (Blueprint $table) {
            // D01/D05: documento usado como N.º de afiliación (dni|cuit).
            // NO es fuente de verdad: el tipo de titular vive en clients.type (D01-A).
            // En PostgreSQL el campo termina NOT NULL (ver abajo); SQLite lo deja nullable.
            $table->string('document_type')->nullable();
            $table->index(['client_id', 'document_type']);
        });

        // Restricciones avanzadas SÓLO en PostgreSQL (misma filosofía que billing_day).
        // La base está vacía (sin afiliaciones históricas): el campo es obligatorio en PG.
        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE affiliations ALTER COLUMN document_type SET NOT NULL');
            DB::statement("ALTER TABLE affiliations ADD CONSTRAINT affiliations_document_type_check CHECK (document_type in ('dni', 'cuit'))");
        }
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE affiliations DROP CONSTRAINT IF EXISTS affiliations_document_type_check');
            DB::statement('ALTER TABLE affiliations ALTER COLUMN document_type DROP NOT NULL');
        }

        Schema::table('affiliations', function (Blueprint $table) {
            $table->dropIndex(['client_id', 'document_type']);
            $table->dropColumn('document_type');
        });
    }
};
