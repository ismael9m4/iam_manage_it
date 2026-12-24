<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * POST-F9 Budget: "Condiciones de pago" del presupuesto (texto libre).
 *
 * Auditoría previa de compatibilidad:
 * - `budgets.valid_until` YA EXISTE (2026_08_29_000009) y cubre el concepto
 *   "Vencimiento" → se reutiliza, no se crea columna nueva ni se duplica.
 * - No existía ningún campo que representara condiciones de pago en `budgets`
 *   (`affiliations.early_payment_discount_pct` y `payment_methods` pertenecen a
 *   otros dominios y NO son reutilizables: uno es un porcentaje de descuento
 *   anticipado y el otro es un método de pago del módulo financiero).
 *
 * Decisión: columna NUEVA `payment_terms` string NULLABLE.
 * - NULLABLE ⇒ los presupuestos existentes (ya persistidos) siguen siendo válidos
 *   sin backfill: no se inventa un valor histórico que el sistema nunca capturó.
 * - Sin NOT NULL ⇒ migración no destructiva y reversible.
 * - Sin lista rígida (enum/check): el dominio admite "Contado",
 *   "50% anticipo / 50% contra entrega", "Transferencia bancaria a 30 días", etc.
 * - 500 caracteres: suficiente para condiciones reales sin abusar del campo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('budgets', function (Blueprint $table) {
            $table->string('payment_terms', 500)->nullable()->after('valid_until');
        });
    }

    public function down(): void
    {
        Schema::table('budgets', function (Blueprint $table) {
            $table->dropColumn('payment_terms');
        });
    }
};
