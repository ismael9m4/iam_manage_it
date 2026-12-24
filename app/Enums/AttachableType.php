<?php

namespace App\Enums;

use App\Models\Budget;
use App\Models\Client;
use App\Models\Equipment;
use App\Models\LaboratoryEntry;
use App\Models\Service;

/**
 * Entidades permitidas para archivos adjuntos (D026, #34).
 * clients|equipment|services|laboratory_entries|budgets.
 */
enum AttachableType: string
{
    case Client = 'client';
    case Equipment = 'equipment';
    case Service = 'service';
    case LaboratoryEntry = 'laboratory_entry';
    case Budget = 'budget';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Mapea el tipo corto al FQCN del modelo (whitelist D026).
     */
    public function modelClass(): string
    {
        return match ($this) {
            self::Client => Client::class,
            self::Equipment => Equipment::class,
            self::Service => Service::class,
            self::LaboratoryEntry => LaboratoryEntry::class,
            self::Budget => Budget::class,
        };
    }

    /**
     * Tipo short a partir del FQCN. null si no está en la whitelist D026.
     */
    public static function fromModelClass(string $class): ?self
    {
        foreach (self::cases() as $case) {
            if ($case->modelClass() === $class) {
                return $case;
            }
        }

        return null;
    }
}
