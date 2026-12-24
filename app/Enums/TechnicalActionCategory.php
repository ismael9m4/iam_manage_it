<?php

namespace App\Enums;

/**
 * Categoría de acción técnica del catálogo (DATABASE.md technical_actions.category, #97).
 */
enum TechnicalActionCategory: string
{
    case Software = 'software';
    case Hardware = 'hardware';
    case Maintenance = 'maintenance';
    case Network = 'network';
    case Survey = 'survey';
    case Other = 'other';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::Software => 'Software',
            self::Hardware => 'Hardware',
            self::Maintenance => 'Mantenimiento',
            self::Network => 'Red',
            self::Survey => 'Relevamiento',
            self::Other => 'Otro',
        };
    }
}
