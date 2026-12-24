<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Plantillas de etiquetas/stickers (DATABASE.md §275–276, #53).
        Schema::create('label_templates', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('name');
            $table->string('kind'); // inventory|survey|maintenance_review|warranty
            $table->json('layout_config')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->index('kind');
        });

        // Registro APPEND-ONLY de cada solicitud de generación (#65, D021: sin máquina de estados).
        Schema::create('label_generations', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('template_id')->nullable()->constrained('label_templates')->nullOnDelete();
            $table->string('kind'); // inventory|survey|maintenance_review|warranty
            $table->foreignId('requested_by')->constrained('users');
            $table->json('criteria')->nullable(); // equipos/servicio/copies/size/output/observaciones
            $table->unsignedInteger('copies')->default(1);
            $table->string('size_preset')->default('medium'); // small|medium|large|custom
            $table->string('output_format')->default('pdf'); // svg|png|pdf
            $table->timestamp('created_at');

            $table->index(['created_at']);
            $table->index(['kind']);
        });

        Schema::create('label_generation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('generation_id')->constrained('label_generations')->cascadeOnDelete();
            $table->foreignId('equipment_id')->nullable()->constrained('equipment')->cascadeOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('services')->cascadeOnDelete();
            $table->timestamp('created_at');

            $table->index(['generation_id']);
            $table->index(['equipment_id']);
            $table->index(['service_id']);
        });

        // Garantías (#54–#58, DATABASE.md §215–219, DOMAIN.md §83–85, D021).
        Schema::create('guarantees', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('service_id')->constrained('services');
            $table->foreignId('equipment_id')->constrained('equipment');
            $table->foreignId('client_id')->constrained('clients');
            $table->date('start_date');
            $table->unsignedInteger('period_value'); // CHECK(>0) en PostgreSQL
            $table->string('period_unit'); // days|months|years
            $table->date('end_date'); // CALCULADO y almacenado (DOMAIN.md §83); end_date >= start_date
            $table->string('status')->default('active'); // active|annulled (D021); expiring/expired DERIVADOS
            $table->timestamp('annulled_at')->nullable();
            $table->string('annulled_reason')->nullable();
            $table->foreignId('annulled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('sticker_generated_at')->nullable();
            $table->timestamps();

            $table->index(['service_id']);
            $table->index(['equipment_id']);
            $table->index(['client_id']);
            $table->index(['status']);
            $table->index(['end_date']);
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE guarantees ADD CONSTRAINT guarantees_period_value_check CHECK (period_value > 0)');
            DB::statement('ALTER TABLE guarantees ADD CONSTRAINT guarantees_end_date_check CHECK (end_date >= start_date)');
            DB::statement('ALTER TABLE guarantees ADD CONSTRAINT guarantees_period_unit_check CHECK (period_unit IN (\'days\', \'months\', \'years\'))');
            DB::statement('ALTER TABLE guarantees ADD CONSTRAINT guarantees_status_check CHECK (status IN (\'active\', \'annulled\'))');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('guarantees');
        Schema::dropIfExists('label_generation_items');
        Schema::dropIfExists('label_generations');
        Schema::dropIfExists('label_templates');
    }
};
