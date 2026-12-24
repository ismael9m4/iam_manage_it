<?php

namespace App\Enums;

enum ChangeStatus: string
{
    case Draft = 'draft';
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Implemented = 'implemented';
    case Cancelled = 'cancelled';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Borrador',
            self::Pending => 'Pendiente de aprobación',
            self::Approved => 'Aprobado',
            self::Rejected => 'Rechazado',
            self::Implemented => 'Implementado',
            self::Cancelled => 'Cancelado',
        };
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Rejected, self::Implemented, self::Cancelled], true);
    }
}
