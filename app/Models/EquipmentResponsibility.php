<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Responsable de un activo (append-only, patrón D019/D079). */
class EquipmentResponsibility extends Model
{
    // La tabla usa assigned_at/unassigned_at; no tiene created_at/updated_at.
    public $timestamps = false;

    protected $fillable = [
        'equipment_id', 'user_id', 'assigned_by', 'assigned_at', 'unassigned_at', 'reason',
    ];

    protected function casts(): array
    {
        return ['assigned_at' => 'datetime', 'unassigned_at' => 'datetime'];
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function scopeCurrent(Builder $query): Builder
    {
        return $query->whereNull('unassigned_at');
    }
}
