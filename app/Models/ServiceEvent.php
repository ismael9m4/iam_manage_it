<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Historial de cambios del servicio (#19), APPEND-ONLY (DATABASE.md service_events).
 * Nunca UPDATE ni DELETE: solo INSERT.
 */
class ServiceEvent extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'service_id',
        'event_type',
        'from_value',
        'to_value',
        'user_id',
        'data',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'data' => 'array',
        ];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function update(array $attributes = [], array $options = []): bool
    {
        throw new \LogicException('Service events are append-only and cannot be updated.');
    }

    public function delete(): bool
    {
        throw new \LogicException('Service events are append-only and cannot be deleted.');
    }

    public function forceDelete(): bool
    {
        throw new \LogicException('Service events are append-only and cannot be force deleted.');
    }
}
