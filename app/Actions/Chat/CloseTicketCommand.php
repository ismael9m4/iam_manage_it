<?php

namespace App\Actions\Chat;

use App\Enums\TicketStatus;
use App\Services\AuditLogger;
use App\Services\Helpdesk\TicketService;
use Illuminate\Validation\ValidationException;

class CloseTicketCommand implements ChatCommand
{
    public function __construct(private readonly TicketService $tickets) {}

    public function name(): string
    {
        return 'ticket_cerrar';
    }

    public function match(string $text): ?array
    {
        return preg_match('/^ticket\s+cerrar\s+(TKT-\d{6,7})$/iu', $text, $m) ? [strtoupper($m[1])] : null;
    }

    public function requiresIdentity(): bool
    {
        return true;
    }

    public function handle(ChatContext $context, array $matches): ChatReply
    {
        $ticket = $context->ownTickets()->where('number', $matches[0])->first();

        if (! $ticket || ! $context->user->can('close', $ticket)) {
            return ChatReply::denied('Ticket no encontrado o sin permiso para cerrarlo.');
        }

        $from = $ticket->status;
        try {
            $this->tickets->changeStatus($ticket, TicketStatus::Closed, $context->user, 'Cierre desde Google Chat');
        } catch (ValidationException) {
            return ChatReply::denied('El ticket sólo puede cerrarse cuando está resuelto (estado actual: '.$from->label().').');
        }

        AuditLogger::logActor('chat.ticket.status_changed', 'chat', $ticket, $context->user, [
            'number' => $ticket->number,
            'from' => $from->value,
            'to' => TicketStatus::Closed->value,
        ], null, $context->request);

        return ChatReply::ok("Ticket {$ticket->number} cerrado.", $ticket);
    }
}
