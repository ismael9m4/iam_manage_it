<?php

namespace App\Enums;

/**
 * Tipos de etiqueta/sticker (#52–#56, DATABASE.md §275).
 * inventory|survey|maintenance_review|warranty.
 */
enum LabelKind: string
{
    case Inventory = 'inventory';
    case Survey = 'survey';
    case MaintenanceReview = 'maintenance_review';
    case Warranty = 'warranty';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::Inventory => 'Inventario',
            self::Survey => 'Relevamiento',
            self::MaintenanceReview => 'Revisión / Mantenimiento',
            self::Warranty => 'Garantía de servicio',
        };
    }
}
