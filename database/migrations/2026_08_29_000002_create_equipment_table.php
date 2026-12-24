<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment', function (Blueprint $table) {
            $table->id();
            $table->char('ulid', 26)->nullable()->unique();

            // Código legible permanente (D017): EQ-0000001, nunca cambia ni se reutiliza.
            $table->string('internal_code')->unique();
            $table->foreignId('equipment_type_id')->constrained()->restrictOnDelete();

            $table->string('category')->nullable();
            $table->string('brand')->nullable();
            $table->string('model')->nullable();
            $table->string('serial_number')->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->date('acquired_at')->nullable();

            // Dimensiones separadas (D024 / requerimiento §12):
            // propietario (cliente), afiliación actual y ubicación descriptiva (D020).
            $table->foreignId('owner_client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->foreignId('current_affiliation_id')->nullable()->constrained('affiliations')->nullOnDelete();

            // D020: ubicación descriptiva libre; NO existe equipment_locations en V1.
            $table->string('location_description')->nullable();

            // STATE-MACHINES.md Equipment.status
            $table->string('status')->default('active');
            // Equipment.condition
            $table->string('condition')->nullable();

            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('equipment_attribute_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('definition_id')->constrained('equipment_attribute_definitions')->cascadeOnDelete();
            // Columnas TIPADAS según data_type (DATABASE.md): no todo-texto.
            $table->string('value_text')->nullable();
            $table->decimal('value_decimal', 14, 2)->nullable();
            $table->date('value_date')->nullable();
            $table->boolean('value_boolean')->nullable();

            $table->unique(['equipment_id', 'definition_id']);
        });

        Schema::table('equipment', function (Blueprint $table) {
            $table->index('equipment_type_id');
            $table->index('serial_number');
            $table->index('owner_client_id');
            $table->index('status');
            $table->index('condition');
        });

        Schema::table('equipment_attribute_values', function (Blueprint $table) {
            $table->index('equipment_id');
            $table->index('definition_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment_attribute_values');
        Schema::dropIfExists('equipment');
    }
};
