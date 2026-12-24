<?php

namespace App\Enums;

/**
 * Estado DERIVADO (cache, D014) de un cargo (movimiento type=charge).
 * Se recalcula desde payment_allocations tras cada cambio; nunca editable a mano.
 */
enum ChargeStatus: string
{
    case Pending = 'pending';
    case Partial = 'partial';
    case Paid = 'paid';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente',
            self::Partial => 'Parcial',
            self::Paid => 'Pagado',
        };
    }
}
