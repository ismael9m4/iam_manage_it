<?php

namespace App\Enums;

/** Tipo de solicitud de mesa de ayuda (Fase 10, D101). */
enum RequestType: string
{
    case NewAsset = 'new_asset';
    case Change = 'change';
    case Responsible = 'responsible';
    case Access = 'access';

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::NewAsset => 'Alta',
            self::Change => 'Cambio',
            self::Responsible => 'Responsable',
            self::Access => 'Acceso',
        };
    }
}
