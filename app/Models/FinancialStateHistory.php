<?php

namespace App\Models;

use App\Enums\FinancialStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Historial de cambios del estado financiero cacheado del cliente (#81, D022).
 * Append-only: cada fila registra el motivo y el actor (usuario o sistema).
 */
class FinancialStateHistory extends Model
{
    /** @use HasFactory<FinancialStateHistoryFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'client_id',
        'from_status',
        'to_status',
        'reason',
        'actor_user',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'from_status' => FinancialStatus::class,
            'to_status' => FinancialStatus::class,
            'created_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user');
    }
}
