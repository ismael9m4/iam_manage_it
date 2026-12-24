<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Historial de estados del ingreso de laboratorio (D016), APPEND-ONLY (DATABASE.md).
 * Nunca UPDATE ni DELETE: solo INSERT.
 */
class LaboratoryEntryStatusHistory extends Model
{
    use HasFactory;

    protected $table = 'laboratory_entry_status_history';

    public $timestamps = false;

    protected $fillable = [
        'entry_id',
        'from_status',
        'to_status',
        'reason',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function entry(): BelongsTo
    {
        return $this->belongsTo(LaboratoryEntry::class, 'entry_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function update(array $attributes = [], array $options = []): bool
    {
        throw new \LogicException('Laboratory entry status history is append-only and cannot be updated.');
    }

    public function delete(): bool
    {
        throw new \LogicException('Laboratory entry status history is append-only and cannot be deleted.');
    }

    public function forceDelete(): bool
    {
        throw new \LogicException('Laboratory entry status history is append-only and cannot be force deleted.');
    }
}
