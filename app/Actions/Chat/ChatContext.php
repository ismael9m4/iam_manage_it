<?php

namespace App\Actions\Chat;

use App\Models\ChatIdentity;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Contexto de un comando de Google Chat: usuario interno ya resuelto por
 * `chat_identities` (D083). Los comandos sólo operan sobre el alcance propio.
 */
final class ChatContext
{
    public function __construct(
        public readonly ?User $user,
        public readonly ?ChatIdentity $identity,
        public readonly ?Request $request,
    ) {}

    /**
     * Tickets "propios" del remitente (D089): creados por él, asignados a él
     * (asignación vigente) o del cliente vinculado a su identidad de chat.
     * Evita exponer tickets de otros usuarios aunque el rol pueda verlos en web.
     */
    public function ownTickets(): Builder
    {
        $user = $this->user;
        $clientId = $this->identity?->client_id;

        return Ticket::query()->where(function (Builder $q) use ($user, $clientId) {
            $q->where('created_by', $user?->id)
                ->orWhereHas('assignments', fn (Builder $a) => $a
                    ->whereNull('unassigned_at')
                    ->where('user_id', $user?->id));

            if ($clientId) {
                $q->orWhere('client_id', $clientId);
            }
        });
    }
}
