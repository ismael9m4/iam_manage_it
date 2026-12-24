<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 10: sede física de activos y servicios. `services.visit_address` se conserva
 * por compatibilidad (dirección puntual del servicio).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('equipment', function (Blueprint $table) {
            $table->foreignId('site_id')->nullable()->after('owner_client_id')->constrained('sites')->nullOnDelete();
            $table->index('site_id');
        });

        Schema::table('services', function (Blueprint $table) {
            $table->foreignId('site_id')->nullable()->after('affiliation_id')->constrained('sites')->nullOnDelete();
            $table->index('site_id');
        });
    }

    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropIndex(['site_id']);
            $table->dropConstrainedForeignId('site_id');
        });

        Schema::table('equipment', function (Blueprint $table) {
            $table->dropIndex(['site_id']);
            $table->dropConstrainedForeignId('site_id');
        });
    }
};
