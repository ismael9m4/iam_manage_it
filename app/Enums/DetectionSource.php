<?php

namespace App\Enums;

/**
 * Origen de una detección de inventario (D077).
 * Una detección puede no estar identificada aún (equipment_id NULL).
 */
enum DetectionSource: string
{
    case Manual = 'manual';
    case Import = 'import';
    case Scan = 'scan';
    case GoogleChat = 'google_chat';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Manual',
            self::Import => 'Importación',
            self::Scan => 'Escaneo',
            self::GoogleChat => 'Google Chat',
        };
    }
}
