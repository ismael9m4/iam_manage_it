<?php

namespace App\Enums;

/**
 * Tipo profesional del especialista (DATABASE.md specialists.professional_type).
 */
enum SpecialistProfessionalType: string
{
    case Technician = 'technician';
    case Engineer = 'engineer';
    case Medical = 'medical';
    case Installer = 'installer';
    case RemoteSupport = 'remote_support';
    case Other = 'other';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::Technician => 'Técnico',
            self::Engineer => 'Ingeniero',
            self::Medical => 'Médico',
            self::Installer => 'Instalador',
            self::RemoteSupport => 'Soporte remoto',
            self::Other => 'Otro',
        };
    }
}
