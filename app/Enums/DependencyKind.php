<?php

namespace App\Enums;

/**
 * Tipo de dependencia en el mapa de dependencias (D081).
 */
enum DependencyKind: string
{
    case DependsOn = 'depends_on';
    case HostedOn = 'hosted_on';
    case ConnectedTo = 'connected_to';
    case Supports = 'supports';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::DependsOn => 'Depende de',
            self::HostedOn => 'Alojado en',
            self::ConnectedTo => 'Conectado a',
            self::Supports => 'Soporta a',
        };
    }
}
