<?php

namespace App\Enums;

/**
 * Unidad de período de vigencia de una garantía (DOMAIN.md §84).
 * days|months|years.
 */
enum GuaranteePeriodUnit: string
{
    case Days = 'days';
    case Months = 'months';
    case Years = 'years';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::Days => 'días',
            self::Months => 'meses',
            self::Years => 'años',
        };
    }
}
