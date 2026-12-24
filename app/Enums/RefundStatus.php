<?php

namespace App\Enums;

/**
 * Estados del ciclo de vida de un reintegro (STATE-MACHINES Refund, D021).
 */
enum RefundStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Executed = 'executed';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente',
            self::Approved => 'Aprobado',
            self::Executed => 'Realizado',
            self::Rejected => 'Rechazado',
            self::Cancelled => 'Cancelado',
        };
    }

    /**
     * Transiciones válidas según STATE-MACHINES.md (Refund).
     *
     * @return array<int, RefundStatus>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Approved, self::Rejected, self::Cancelled],
            self::Approved => [self::Executed, self::Rejected],
            self::Executed, self::Rejected, self::Cancelled => [],
        };
    }

    public function canTransitionTo(RefundStatus $to): bool
    {
        return in_array($to, $this->allowedTransitions(), true);
    }
}
