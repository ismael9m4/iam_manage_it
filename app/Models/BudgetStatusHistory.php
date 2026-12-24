<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Historial de estados del presupuesto (D016), APPEND-ONLY (DATABASE.md §210).
 * Nunca UPDATE ni DELETE: solo INSERT.
 */
class BudgetStatusHistory extends Model
{
    use HasFactory;

    protected $table = 'budget_status_histories';

    public $timestamps = false;

    protected $fillable = [
        'budget_id',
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

    public function budget(): BelongsTo
    {
        return $this->belongsTo(Budget::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function update(array $attributes = [], array $options = []): bool
    {
        throw new \LogicException('Budget status history is append-only and cannot be updated.');
    }

    public function delete(): bool
    {
        throw new \LogicException('Budget status history is append-only and cannot be deleted.');
    }

    public function forceDelete(): bool
    {
        throw new \LogicException('Budget status history is append-only and cannot be force deleted.');
    }
}
