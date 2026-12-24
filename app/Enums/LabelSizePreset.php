<?php

namespace App\Enums;

/**
 * Presets de tamaño de etiqueta (#52, #67): pequeño, mediano, grande, personalizado.
 */
enum LabelSizePreset: string
{
    case Small = 'small';
    case Medium = 'medium';
    case Large = 'large';
    case Custom = 'custom';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::Small => 'Pequeño',
            self::Medium => 'Mediano',
            self::Large => 'Grande',
            self::Custom => 'Personalizado',
        };
    }

    /**
     * Dimensiones en milímetros por preset. A4 = 210×297 mm.
     *
     * @return array{width: int, height: int}
     */
    public function dimensionsMm(): array
    {
        return match ($this) {
            self::Small => ['width' => 50, 'height' => 30],
            self::Medium => ['width' => 70, 'height' => 40],
            self::Large => ['width' => 100, 'height' => 60],
            self::Custom => ['width' => 70, 'height' => 40], // override desde form
        };
    }
}
