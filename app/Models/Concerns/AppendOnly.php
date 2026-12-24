<?php

namespace App\Models\Concerns;

use LogicException;

/**
 * Historial append-only (D091): las filas se insertan y nunca se modifican ni
 * borran desde la aplicación. La base PostgreSQL lo refuerza con un trigger.
 */
trait AppendOnly
{
    public static function bootAppendOnly(): void
    {
        static::updating(function () {
            throw new LogicException('Registro histórico inmutable: no puede modificarse.');
        });

        static::deleting(function () {
            throw new LogicException('Registro histórico inmutable: no puede eliminarse.');
        });
    }
}
