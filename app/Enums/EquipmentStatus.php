<?php

namespace App\Enums;

/**
 * Estado OPERATIVO del equipo (STATE-MACHINES.md Equipment.status, D021/D020).
 * Dimensión separada de la contractual (affiliations) y de la financiera (clients.financial_status).
 */
enum EquipmentStatus: string
{
    case Active = 'active';
    case InMaintenance = 'in_maintenance';
    case InLaboratory = 'in_laboratory';
    case OutOfService = 'out_of_service';
    case Retired = 'retired';
    case Sold = 'sold';
    case Lost = 'lost';
    case Other = 'other';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Activo',
            self::InMaintenance => 'En mantenimiento',
            self::InLaboratory => 'En laboratorio',
            self::OutOfService => 'Fuera de servicio',
            self::Retired => 'Retirado',
            self::Sold => 'Vendido',
            self::Lost => 'Perdido',
            self::Other => 'Otro',
        };
    }

    /**
     * Transiciones válidas según STATE-MACHINES.md Equipment.status.
     * Operativas entre active/in_maintenance/in_laboratory/out_of_service/other;
     * terminales (retired|sold|lost) alcanzables desde cualquiera y revertibles.
     *
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        $terminal = [self::Retired, self::Sold, self::Lost];

        return match ($this) {
            self::Retired, self::Sold, self::Lost => [
                self::Active, self::InMaintenance, self::InLaboratory, self::OutOfService, self::Other,
            ],
            self::Active, self::InMaintenance, self::InLaboratory, self::OutOfService, self::Other => [
                self::Active, self::InMaintenance, self::InLaboratory, self::OutOfService, self::Other, ...$terminal,
            ],
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->allowedTransitions(), true);
    }

    /** true solo para los estados terminales (retired|sold|lost). */
    public function isTerminal(): bool
    {
        return in_array($this, [self::Retired, self::Sold, self::Lost], true);
    }
}
