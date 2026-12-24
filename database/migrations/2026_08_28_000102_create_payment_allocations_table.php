<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('charge_movement_id')->constrained('financial_movements')->cascadeOnDelete();
            $table->foreignId('source_movement_id')->constrained('financial_movements')->cascadeOnDelete();
            $table->decimal('amount', 14, 2); // CHECK(>0)
            $table->foreignId('allocated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('allocated_at')->useCurrent();
            $table->string('notes')->nullable();
            // INTERPRETACIÓN documentada (PHASE-2-FINANCE-DESIGN-REVIEW §8): reversión append-only.
            $table->foreignId('reverses_allocation_id')->nullable()->constrained('payment_allocations')->nullOnDelete();
            $table->timestamp('created_at')->nullable();
        });

        Schema::table('payment_allocations', function (Blueprint $table) {
            $table->index('charge_movement_id');
            $table->index('source_movement_id');
            $table->index('allocated_at');
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE payment_allocations ADD CONSTRAINT payment_allocations_amount_check CHECK (amount > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_allocations');
    }
};
