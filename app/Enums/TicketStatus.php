<?php

namespace App\Enums;

/**
 * Estado de PROCESO del ticket de mesa de ayuda (Fase 10).
 * Dimensión separada de la contractual, financiera y operativa.
 */
enum TicketStatus: string
{
    case New = 'new';
    case Triaged = 'triaged';
    case Assigned = 'assigned';
    case InProgress = 'in_progress';
    case Resolved = 'resolved';
    case Closed = 'closed';
    case Cancelled = 'cancelled';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::New => 'Nuevo',
            self::Triaged => 'Triajeado',
            self::Assigned => 'Asignado',
            self::InProgress => 'En curso',
            self::Resolved => 'Resuelto',
            self::Closed => 'Cerrado',
            self::Cancelled => 'Cancelado',
        };
    }

    /** @return array<int, self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::New => [self::Triaged, self::Assigned, self::Cancelled],
            self::Triaged => [self::Assigned, self::Cancelled],
            self::Assigned => [self::InProgress, self::Cancelled],
            self::InProgress => [self::Resolved, self::Cancelled],
            self::Resolved => [self::Closed, self::InProgress],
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

    /** Permiso requerido para la transición (convención tickets.{action}). */
    public static function actionFor(self $from, self $to): string
    {
        if ($to === self::Cancelled) {
            return 'tickets.cancel';
        }

        if ($to === self::Closed || $to === self::Resolved) {
            return 'tickets.close';
        }

        if ($from === self::New && $to === self::Triaged) {
            return 'tickets.update';
        }

        // Trabajar o reabrir el propio ticket es una actualización (D098): el técnico
        // asignado avanza sin necesitar tickets.assign.
        if ($to === self::InProgress) {
            return 'tickets.update';
        }

        return 'tickets.assign';
    }
}
