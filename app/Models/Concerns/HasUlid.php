<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/**
 * Genera una ULID pública para raíces de agregado (D017).
 * La PK interna sigue siendo BIGSERIAL; la ULID se expone en URLs públicas.
 */
trait HasUlid
{
    public static function bootHasUlid(): void
    {
        static::creating(function ($model) {
            if (empty($model->ulid)) {
                $model->ulid = (string) Str::ulid();
            }
        });
    }
}
