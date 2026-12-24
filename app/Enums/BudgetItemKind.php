<?php

namespace App\Enums;

/**
 * Tipo de línea del presupuesto (#27 items): producto, repuesto, mano de obra o servicio.
 */
enum BudgetItemKind: string
{
    case Product = 'product';
    case SparePart = 'spare_part';
    case Labor = 'labor';
    case Service = 'service';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::Product => 'Producto',
            self::SparePart => 'Repuesto',
            self::Labor => 'Mano de obra',
            self::Service => 'Servicio',
        };
    }
}
