<?php

namespace App\Enums;

/**
 * Estado de PROCESO del ingreso de laboratorio (STATE-MACHINES.md LaboratoryEntry, D021).
 * Dimensión separada de la operativa del equipo (equipment.status).
 */
enum LaboratoryEntryStatus: string
{
    case Open = 'open';
    case InProgress = 'in_progress';
    case ReadyForPickup = 'ready_for_pickup';
    case Closed = 'closed';
    case Cancelled = 'cancelled';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Ingresado',
            self::InProgress => 'En laboratorio',
            self::ReadyForPickup => 'Listo para retirar',
            self::Closed => 'Cerrado (egreso)',
            self::Cancelled => 'Cancelado',
        };
    }

    /**
     * Transiciones válidas según STATE-MACHINES.md LaboratoryEntry.
     * closed/cancelled son terminales: no admiten transiciones de salida.
     *
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Open => [self::InProgress, self::Cancelled],
            self::InProgress => [self::ReadyForPickup, self::Closed, self::Cancelled],
            self::ReadyForPickup => [self::Closed, self::Cancelled],
            self::Closed, self::Cancelled => [],
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->allowedTransitions(), true);
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Closed, self::Cancelled], true);
    }

    /**
     * Permiso requerido para una transición (STATE-MACHINES.md LaboratoryEntry).
     * Convención laboratory.{action}; el middleware del status route exige laboratory.update
     * como base, y esta acción decide el permiso adicional necesario.
     */
    public static function actionFor(self $from, self $to): string
    {
        if ($to === self::Closed) {
            return 'laboratory.close_egress';
        }

        if ($to === self::Cancelled) {
            return 'laboratory.cancel';
        }

        return 'laboratory.update';
    }
}
