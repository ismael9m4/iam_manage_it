<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_movements', function (Blueprint $table) {
            $table->id();
            $table->char('ulid', 26)->nullable()->unique();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            // D013: type con signo. charge/debit (+) · payment/credit (−) · refund (+) · adjustment (±)
            $table->string('type'); // charge|payment|credit|debit|refund|adjustment
            $table->string('subtype')->nullable(); // membership_fee|bonification|discount|surcharge|correction|reversal|...
            // D013: amount con signo; CHECK(amount <> 0).
            $table->decimal('amount', 14, 2);
            $table->string('currency', 3)->nullable(); // single-currency por defecto (Pendiente #4)
            $table->timestamp('occurred_at');
            $table->string('concept');
            $table->string('reference')->nullable(); // p.ej. PAY-0000001 (D017)
            $table->foreignId('affiliation_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('period_year')->nullable();
            $table->unsignedSmallInteger('period_month')->nullable();
            $table->date('due_date')->nullable();
            $table->foreignId('payment_method_id')->nullable()->constrained()->nullOnDelete();
            $table->json('payment_metadata')->nullable(); // D025
            // D014: CACHE del estado derivado del cargo, solo poblada en filas type=charge.
            $table->string('charge_status')->nullable(); // pending|partial|paid
            $table->foreignId('corrects_movement_id')->nullable()->constrained('financial_movements')->nullOnDelete();
            $table->string('correction_kind')->nullable(); // reversal|adjustment
            $table->foreignId('refund_id')->nullable();
            $table->uuid('idempotency_key')->nullable()->unique(); // D013
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();
        });

        Schema::table('financial_movements', function (Blueprint $table) {
            $table->index('client_id');
            $table->index(['client_id', 'occurred_at']);
            $table->index('affiliation_id');
            $table->index('type');
            $table->index('corrects_movement_id');
        });

        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->char('ulid', 26)->nullable()->unique();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 14, 2); // CHECK(>0)
            $table->string('reason_category'); // duplicate_payment|incorrect_charge|service_cancellation|credit_balance|admin_error|other
            $table->text('reason');
            $table->string('status')->default('pending'); // pending|approved|executed|rejected|cancelled
            $table->foreignId('payment_method_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reference')->nullable();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('executed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('executed_at')->nullable();
            $table->text('rejected_reason')->nullable();
            $table->text('cancelled_reason')->nullable();
            $table->foreignId('movement_id')->nullable(); // FK a financial_movements, creado AL ejecutar (circular)
            $table->timestamps();
        });

        // FK cruzadas (refund <-> movement) para resolver la dependencia circular.
        Schema::table('financial_movements', function (Blueprint $table) {
            $table->foreign('refund_id')->references('id')->on('refunds')->nullOnDelete();
        });
        Schema::table('refunds', function (Blueprint $table) {
            $table->foreign('movement_id')->references('id')->on('financial_movements')->nullOnDelete();
            $table->index('client_id');
            $table->index('status');
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE financial_movements ADD CONSTRAINT financial_movements_amount_check CHECK (amount <> 0)');
            DB::statement('ALTER TABLE refunds ADD CONSTRAINT refunds_amount_check CHECK (amount > 0)');
            // Idempotencia de cuotas del scheduler (#86, D013): único parcial por afiliación+período.
            DB::statement("CREATE UNIQUE INDEX financial_movements_membership_fee_unique ON financial_movements (affiliation_id, period_year, period_month) WHERE type = 'charge' AND subtype = 'membership_fee'");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('financial_movements');
    }
};
