<?php

namespace App\Enums;

/**
 * Estado CONTRACTUAL de la afiliación (D022).
 * Solo estados contractuales; la morosidad NO existe aquí (vive en la dimensión financiera).
 */
enum AffiliationStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
    case Cancelled = 'cancelled';
    case Finished = 'finished';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Activa',
            self::Suspended => 'Suspendida',
            self::Cancelled => 'Cancelada',
            self::Finished => 'Finalizada',
        };
    }

    /**
     * Transiciones válidas según architecture/STATE-MACHINES.md.
     * Un contrato terminado (cancelled/finished) NO se reactiva; se crea una nueva afiliación.
     */
    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    public function isTerminal(): bool
    {
        return $this->allowedTransitions() === [];
    }

    /**
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Active => [self::Suspended, self::Cancelled, self::Finished],
            // POST-F9 #3: una afiliación suspendida puede darse de baja (cancelled), igual que
            // una activa. La reactivación sigue siendo el único camino hacia active.
            self::Suspended => [self::Active, self::Cancelled],
            self::Cancelled, self::Finished => [],
        };
    }
}
