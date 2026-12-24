<?php

namespace App\Enums;

/**
 * Formato de salida para generar etiquetas (D028, #65).
 * svg|png|pdf.
 */
enum LabelOutputFormat: string
{
    case Svg = 'svg';
    case Png = 'png';
    case Pdf = 'pdf';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::Svg => 'SVG',
            self::Png => 'PNG',
            self::Pdf => 'PDF',
        };
    }
}
