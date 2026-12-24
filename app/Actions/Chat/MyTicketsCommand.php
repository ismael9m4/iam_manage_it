<?php

namespace App\Actions\Chat;

use App\Models\Ticket;
use Illuminate\Support\Str;

class MyTicketsCommand implements ChatCommand
{
    private const LIMIT = 10;

    public function name(): string
    {
        return 'mis_tickets';
    }

    public function match(string $text): ?array
    {
        return preg_match('/^\/?mis\s+tickets$/iu', $text) ? [] : null;
    }

    public function requiresIdentity(): bool
    {
        return true;
    }

    public function handle(ChatContext $context, array $matches): ChatReply
    {
        if (! $context->user->can('viewAny', Ticket::class)) {
            return ChatReply::denied('No tiene permiso para consultar tickets.');
        }

        $tickets = $context->ownTickets()
            ->whereNotIn('status', ['closed', 'cancelled'])
            ->orderByDesc('id')
            ->limit(self::LIMIT)
            ->get(['id', 'number', 'subject', 'status']);

        if ($tickets->isEmpty()) {
            return ChatReply::ok('No tiene tickets abiertos.');
        }

        $lines = $tickets->map(fn (Ticket $t) => sprintf(
            '• %s · %s · %s',
            $t->number,
            Str::limit($t->subject, 70),
            $t->status->label()
        ));

        return ChatReply::ok('Sus tickets abiertos (máx. '.self::LIMIT."):\n".$lines->implode("\n"));
    }
}
