<?php

namespace App\Enums;

/**
 * Estado físico del equipo (equipment.condition, DATABASE.md §Equipos).
 */
enum EquipmentCondition: string
{
    case Excellent = 'excellent';
    case Good = 'good';
    case Fair = 'fair';
    case Bad = 'bad';
    case NonFunctional = 'non_functional';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::Excellent => 'Excelente',
            self::Good => 'Bueno',
            self::Fair => 'Regular',
            self::Bad => 'Malo',
            self::NonFunctional => 'No funcional',
        };
    }
}
