<?php

namespace App\Enums;

/**
 * Estado de PROCESO del servicio (STATE-MACHINES.md Service, D021).
 * Dimensión separada de la contractual (affiliations) y de la operativa (equipment).
 */
enum ServiceStatus: string
{
    case Pending = 'pending';
    case Scheduled = 'scheduled';
    case Assigned = 'assigned';
    case InProgress = 'in_progress';
    case WaitingParts = 'waiting_parts';
    case Finished = 'finished';
    case Cancelled = 'cancelled';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente',
            self::Scheduled => 'Programado',
            self::Assigned => 'Asignado',
            self::InProgress => 'En curso',
            self::WaitingParts => 'Esperando repuestos',
            self::Finished => 'Finalizado',
            self::Cancelled => 'Cancelado',
        };
    }

    /**
     * Transiciones válidas según STATE-MACHINES.md Service.
     * finished/cancelled son terminales: no admiten transiciones de salida.
     *
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Scheduled, self::Cancelled],
            self::Scheduled => [self::Assigned, self::Cancelled],
            self::Assigned => [self::InProgress, self::Cancelled],
            self::InProgress => [self::WaitingParts, self::Finished, self::Cancelled],
            self::WaitingParts => [self::InProgress, self::Finished, self::Cancelled],
            self::Finished, self::Cancelled => [],
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->allowedTransitions(), true);
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Finished, self::Cancelled], true);
    }

    /**
     * Permiso requerido para una transición (STATE-MACHINES.md Service).
     * Convención services.{action}; el middleware del status route exige services.update,
     * y esta acción decide el permiso adicional necesario.
     */
    public static function actionFor(self $from, self $to): string
    {
        if ($to === self::Cancelled) {
            return 'services.cancel';
        }

        if ($to === self::Finished) {
            return 'services.close';
        }

        if ($from === self::Scheduled && $to === self::Assigned) {
            return 'services.assign';
        }

        if ($from === self::Pending && $to === self::Scheduled) {
            return 'services.update';
        }

        return 'services.update';
    }
}
