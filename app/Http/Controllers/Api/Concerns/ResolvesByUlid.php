<?php

namespace App\Http\Controllers\Api\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;

/**
 * Resolución de recursos API por ULID (nunca por PK interna) (#38, D029).
 * Fallar con ModelNotFoundException → callback render lo convierte en 404 JSON.
 */
trait ResolvesByUlid
{
    /** @template T of \Illuminate\Database\Eloquent\Model */
    protected function findByUlid(string $modelClass, string $ulid): Model
    {
        if (! Str::isUlid($ulid)) {
            throw (new ModelNotFoundException)->setModel($modelClass, [$ulid]);
        }

        return $modelClass::query()->where('ulid', $ulid)->firstOrFail();
    }

    /** @template T of \Illuminate\Database\Eloquent\Model */
    protected function findByOptionalUlid(string $modelClass, ?string $ulid): ?Model
    {
        return $ulid === null ? null : $this->findByUlid($modelClass, $ulid);
    }
}
