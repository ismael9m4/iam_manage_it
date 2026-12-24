<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Materialización de lectura del historial (D018), APPEND-ONLY.
        // source_type/source_id OBLIGATORIOS apuntan al registro real (regla D018).
        Schema::create('equipment_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_id')->constrained()->cascadeOnDelete();
            $table->timestamp('occurred_at')->useCurrent();
            $table->string('event_type');
            $table->string('title');
            $table->text('summary')->nullable();
            $table->string('source_type');
            $table->string('source_id');
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->jsonb('metadata')->nullable();

            $table->index(['equipment_id', 'occurred_at']);
            $table->index('event_type');
        });

        // Capturas puntuales de atributos técnicos en cambios importantes/relevamientos (D018).
        Schema::create('equipment_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_id')->constrained()->cascadeOnDelete();
            $table->string('source_type')->nullable();
            $table->string('source_id')->nullable();
            $table->jsonb('snapshot');
            $table->foreignId('taken_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['equipment_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment_snapshots');
        Schema::dropIfExists('equipment_history');
    }
};
