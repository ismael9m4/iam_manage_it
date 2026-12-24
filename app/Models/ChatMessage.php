<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Registro append-only de mensajes procesados (idempotencia por google_message_id). */
class ChatMessage extends Model
{
    protected $fillable = [
        'google_message_id', 'provider', 'external_user_id', 'command', 'response',
        'user_id', 'ticket_id',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }
}
