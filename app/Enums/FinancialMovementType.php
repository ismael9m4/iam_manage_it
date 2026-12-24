<?php

namespace App\Enums;

/**
 * Tipo de movimiento financiero (D013). El signo del amount es normativo por tipo:
 * charge(+), debit(+), payment(−), credit(−), refund(+) ejecutado, adjustment(±).
 */
enum FinancialMovementType: string
{
    case Charge = 'charge';
    case Payment = 'payment';
    case Credit = 'credit';
    case Debit = 'debit';
    case Refund = 'refund';
    case Adjustment = 'adjustment';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::Charge => 'Cargo',
            self::Payment => 'Pago',
            self::Credit => 'Crédito',
            self::Debit => 'Débito',
            self::Refund => 'Reintegro',
            self::Adjustment => 'Ajuste',
        };
    }

    /** Movimientos de dinero entrante que pueden asignarse a cargos (fuente de allocation). */
    public function isAllocatableSource(): bool
    {
        return in_array($this, [self::Payment, self::Credit], true);
    }

    /** Movimientos que aumentan la deuda (signo +). */
    public function increasesDebt(): bool
    {
        return in_array($this, [self::Charge, self::Debit], true);
    }
}
