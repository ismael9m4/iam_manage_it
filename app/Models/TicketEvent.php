<?php

namespace App\Models;

use App\Models\Concerns\AppendOnly;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Historial append-only de tickets (Fase 10). */
class TicketEvent extends Model
{
    use AppendOnly;

    public $timestamps = false;

    protected $fillable = [
        'ticket_id', 'event_type', 'from_value', 'to_value', 'user_id', 'data', 'created_at',
    ];

    protected function casts(): array
    {
        return ['data' => 'array', 'created_at' => 'datetime'];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
