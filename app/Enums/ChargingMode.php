<?php

namespace App\Enums;

enum ChargingMode: string
{
    case Advance = 'advance';
    case Due = 'due';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::Advance => 'Anticipado',
            self::Due => 'Vencido',
        };
    }
}
