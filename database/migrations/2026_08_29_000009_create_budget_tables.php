<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Proveedores de repuestos (catálogo simple, módulo SpareParts, #28).
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('tax_id')->nullable();
            $table->string('contact')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('name');
        });

        // Catálogo simple de repuestos con stock básico SIN movimientos V1 (#28, DECISIONS P19).
        Schema::create('spare_parts', function (Blueprint $table) {
            $table->id();
            // Código legible único (no document_sequences: el catálogo usa código propio, #28).
            $table->string('code')->unique();
            $table->string('name');
            $table->string('category')->nullable();
            $table->string('compatible_brand')->nullable();
            $table->decimal('cost', 14, 2)->default(0);
            $table->decimal('price', 14, 2)->default(0);
            $table->integer('stock')->nullable();
            $table->integer('min_stock')->nullable();
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->index('supplier_id');
            $table->index('category');
        });

        // Presupuesto (PRE-000001, D017). Asociable a cliente/equipo/servicio/ingreso (#27).
        Schema::create('budgets', function (Blueprint $table) {
            $table->id();
            $table->char('ulid', 26)->nullable()->unique();
            // Código legible único PRE-000001 vía document_sequences (D017), nunca se reutiliza.
            $table->string('number')->unique();
            $table->foreignId('client_id')->constrained('clients')->restrictOnDelete();
            $table->foreignId('equipment_id')->nullable()->constrained('equipment')->nullOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->foreignId('laboratory_entry_id')->nullable()->constrained('laboratory_entries')->nullOnDelete();

            $table->date('issue_date');
            $table->date('valid_until')->nullable();

            // STATE-MACHINES.md Budget.status
            $table->string('status')->default('draft');

            // Moneda pendiente humana (DECISIONS P4): NULL = DEFAULT de configuración (app).
            $table->char('currency', 3)->nullable();
            // Impuesto genérico configurable (pct) sin pretensión fiscal (DECISIONS P1); NULL = sin impuesto.
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('discount_total', 14, 2)->default(0);
            $table->decimal('tax_rate', 5, 2)->nullable();
            $table->decimal('tax_amount', 14, 2)->default(0);
            $table->decimal('total', 14, 2)->default(0);

            $table->text('notes')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('approved_at')->nullable();
            // Conversión controlada (#29): servicio creado a partir del presupuesto aprobado.
            $table->foreignId('converted_service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->timestamps();

            $table->index('client_id');
            $table->index('status');
            $table->index('valid_until');
            $table->index('equipment_id');
            $table->index('service_id');
            $table->index('laboratory_entry_id');
            $table->index('issue_date');
        });

        // Items SNAPSHOT históricos (-27/#29): valores inmutables, jamás re-calculados retroactivamente.
        Schema::create('budget_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('budget_id')->constrained('budgets')->cascadeOnDelete();
            // kind: product | spare_part | labor | service (#27 items).
            $table->string('kind');
            $table->foreignId('spare_part_id')->nullable()->constrained('spare_parts')->restrictOnDelete();
            $table->string('description');
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('unit_price', 14, 2)->default(0);
            $table->decimal('discount_pct', 5, 2)->default(0);
            $table->decimal('line_total', 14, 2)->default(0);

            $table->index('budget_id');
        });

        // Historial de estados del presupuesto, APPEND-ONLY (D016).
        Schema::create('budget_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('budget_id')->constrained('budgets')->cascadeOnDelete();
            $table->string('from_status');
            $table->string('to_status');
            $table->text('reason')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index('budget_id');
            $table->index('to_status');
        });

        // Integridad a nivel BD (PostgreSQL; suite de integración). SQLite no soporta
        // ADD CONSTRAINT; la validación se cubre en app y en la suite PG.
        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE budget_items ADD CONSTRAINT budget_items_quantity_check CHECK (quantity > 0)');
            DB::statement('ALTER TABLE budget_items ADD CONSTRAINT budget_items_unit_price_check CHECK (unit_price >= 0)');
            DB::statement('ALTER TABLE budget_items ADD CONSTRAINT budget_items_discount_pct_check CHECK (discount_pct >= 0 AND discount_pct <= 100)');
            DB::statement('ALTER TABLE budget_items ADD CONSTRAINT budget_items_line_total_check CHECK (line_total >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('budget_status_histories');
        Schema::dropIfExists('budget_items');
        Schema::dropIfExists('budgets');
        Schema::dropIfExists('spare_parts');
        Schema::dropIfExists('suppliers');
    }
};
