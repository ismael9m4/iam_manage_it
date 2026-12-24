<?php

namespace App\Enums;

/**
 * Tipo de dato declarativo de un atributo dinámico de equipo (DATABASE.md, MODULES.md).
 * Los valores se almacenan en columnas tipadas (value_text/decimal/date/boolean).
 */
enum AttributeDataType: string
{
    case String = 'string';
    case Text = 'text';
    case Integer = 'integer';
    case Decimal = 'decimal';
    case Date = 'date';
    case Boolean = 'boolean';
    case Enum = 'enum';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::String => 'Texto',
            self::Text => 'Texto largo',
            self::Integer => 'Entero',
            self::Decimal => 'Decimal',
            self::Date => 'Fecha',
            self::Boolean => 'Sí/No',
            self::Enum => 'Opción',
        };
    }

    public function isEnum(): bool
    {
        return $this === self::Enum;
    }

    public function isBoolean(): bool
    {
        return $this === self::Boolean;
    }

    /**
     * Tipo de <input> HTML adecuado (para el formulario del módulo UI).
     */
    public function inputType(): string
    {
        return match ($this) {
            self::Integer => 'number',
            self::Decimal => 'number',
            self::Date => 'date',
            self::Boolean => 'checkbox',
            default => 'text',
        };
    }
}
