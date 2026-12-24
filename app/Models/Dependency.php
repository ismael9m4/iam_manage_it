<?php

namespace App\Models;

use App\Enums\DependencyKind;
use App\Models\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Mapa de dependencias entre activos, servicios, sedes y tickets (D081). */
class Dependency extends Model
{
    use HasUlid;

    public function getRouteKeyName(): string
    {
        return 'ulid';
    }

    protected $fillable = [
        'source_type', 'source_id', 'target_type', 'target_id', 'kind', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return ['kind' => DependencyKind::class];
    }

    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    public function target(): MorphTo
    {
        return $this->morphTo();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
