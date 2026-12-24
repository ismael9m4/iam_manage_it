<?php

namespace App\Enums;

/**
 * Estado financiero CACHEADO en clients.financial_status (D012/D013/D022).
 * Nunca fuente de verdad: siempre recalculable desde financial_movements.
 * No implementado en Fase 1 (dimensión financiera); el valor es informativo.
 */
enum FinancialStatus: string
{
    case AlDay = 'al_day';
    case Pending = 'pending';
    case Partial = 'partial';
    case Overdue = 'overdue';
    case Delinquent = 'delinquent';
    case InFavor = 'in_favor';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::AlDay => 'Al día',
            self::Pending => 'Pendiente',
            self::Partial => 'Parcial',
            self::Overdue => 'Vencido',
            self::Delinquent => 'Moroso',
            self::InFavor => 'A favor',
        };
    }
}
