<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->char('ulid', 26)->nullable()->unique();
            $table->string('name')->unique();
            $table->text('description')->nullable();
            $table->decimal('monthly_price', 14, 2);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('plan_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('equipment_type_id')->constrained()->cascadeOnDelete();
            $table->integer('quantity');
            $table->timestamps();
        });

        Schema::table('plan_items', function (Blueprint $table) {
            $table->unique(['plan_id', 'equipment_type_id']);
        });

        // CHECK(quantity > 0) a nivel BD: se aplica en PostgreSQL (suite de integración).
        // SQLite no soporta ADD CONSTRAINT; la validación se cubre en app y en la suite PG.
        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE plan_items ADD CONSTRAINT plan_items_quantity_check CHECK (quantity > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_items');
        Schema::dropIfExists('plans');
    }
};
