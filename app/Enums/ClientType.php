<?php

namespace App\Enums;

enum ClientType: string
{
    case Person = 'person';
    case Company = 'company';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::Person => 'Persona',
            self::Company => 'Empresa',
        };
    }
}
