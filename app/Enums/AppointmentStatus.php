<?php

namespace App\Enums;

/**
 * Estado del turno de Agenda (STATE-MACHINES.md Appointment).
 */
enum AppointmentStatus: string
{
    case Scheduled = 'scheduled';
    case Done = 'done';
    case Cancelled = 'cancelled';
    case Rescheduled = 'rescheduled';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Programado',
            self::Done => 'Realizado',
            self::Cancelled => 'Cancelado',
            self::Rescheduled => 'Reprogramado',
        };
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Done, self::Cancelled], true);
    }
}
