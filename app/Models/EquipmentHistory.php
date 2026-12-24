<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Materialización de lectura del historial técnico (D018), APPEND-ONLY.
 * source_type/source_id OBLIGATORIOS apuntan al registro real; sin origen no hay evento.
 * Nunca UPDATE ni DELETE: solo INSERT.
 */
class EquipmentHistory extends Model
{
    use HasFactory;

    /** La tabla es singular por diseño (D018): equipment_history (ver migración). */
    protected $table = 'equipment_history';

    public $timestamps = false;

    protected $fillable = [
        'equipment_id',
        'occurred_at',
        'event_type',
        'title',
        'summary',
        'source_type',
        'source_id',
        'actor_user_id',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    public function update(array $attributes = [], array $options = []): bool
    {
        throw new \LogicException('Equipment history is append-only and cannot be updated.');
    }

    public function delete(): bool
    {
        throw new \LogicException('Equipment history is append-only and cannot be deleted.');
    }

    public function forceDelete(): bool
    {
        throw new \LogicException('Equipment history is append-only and cannot be force deleted.');
    }
}
