<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('affiliations', function (Blueprint $table) {
            $table->id();
            $table->char('ulid', 26)->nullable()->unique();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained()->cascadeOnDelete();
            $table->date('start_date');
            $table->date('end_date')->nullable();

            // Contractual states only (D022). Morosidad vive en la dimensión financiera.
            $table->string('status')->default('active'); // active|suspended|cancelled|finished

            // HISTÓRICO CONGELADO al contratar (D023): cambiar plans.monthly_price NO lo modifica.
            $table->decimal('monthly_amount', 14, 2);

            $table->string('billing_frequency')->default('monthly'); // monthly|quarterly|semiannual|annual
            $table->string('charging_mode')->default('advance'); // advance|due
            $table->unsignedSmallInteger('billing_day')->default(1); // 1..31

            // Informativos V1 (D023): su aplicación automática queda supeditada a decisión humana.
            $table->decimal('early_payment_discount_pct', 5, 2)->nullable();
            $table->decimal('late_surcharge_pct', 5, 2)->nullable();

            $table->string('affiliation_number')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('affiliation_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('affiliation_id')->constrained()->cascadeOnDelete();
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->text('reason')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::table('affiliations', function (Blueprint $table) {
            $table->index('client_id');
            $table->index('plan_id');
            $table->index('status');
            $table->index('start_date');
        });

        // CHECK(billing_day between 1 and 31) a nivel BD (PostgreSQL; suite de integración).
        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE affiliations ADD CONSTRAINT affiliations_billing_day_check CHECK (billing_day between 1 and 31)');
        }

        Schema::table('affiliation_status_histories', function (Blueprint $table) {
            $table->index(['affiliation_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('affiliation_status_histories');
        Schema::dropIfExists('affiliations');
    }
};
