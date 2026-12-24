<?php

namespace App\Enums;

/**
 * Tipo de servicio/orden (DATABASE.md services.service_type).
 */
enum ServiceType: string
{
    case Home = 'home';
    case Remote = 'remote';
    case Laboratory = 'laboratory';
    case Internal = 'internal';
    case Preventive = 'preventive';
    case Corrective = 'corrective';
    case Installation = 'installation';
    case Survey = 'survey';
    case Other = 'other';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::Home => 'Domicilio',
            self::Remote => 'Remoto',
            self::Laboratory => 'Laboratorio',
            self::Internal => 'Interno',
            self::Preventive => 'Preventivo',
            self::Corrective => 'Correctivo',
            self::Installation => 'Instalación',
            self::Survey => 'Relevamiento',
            self::Other => 'Otro',
        };
    }
}
