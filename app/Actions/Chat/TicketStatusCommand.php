<?php

namespace App\Actions\Chat;

class TicketStatusCommand implements ChatCommand
{
    public function name(): string
    {
        return 'ticket_estado';
    }

    public function match(string $text): ?array
    {
        return preg_match('/^ticket\s+estado\s+(TKT-\d{6,7})$/iu', $text, $m) ? [strtoupper($m[1])] : null;
    }

    public function requiresIdentity(): bool
    {
        return true;
    }

    public function handle(ChatContext $context, array $matches): ChatReply
    {
        $ticket = $context->ownTickets()
            ->with('currentAssignment.user:id,name')
            ->where('number', $matches[0])
            ->first();

        // Mismo mensaje para "no existe" y "sin permiso": no revela existencia.
        if (! $ticket || ! $context->user->can('view', $ticket)) {
            return ChatReply::denied('Ticket no encontrado o sin permiso para verlo.');
        }

        return ChatReply::ok(sprintf(
            "%s · %s\nEstado: %s · Prioridad: %s\nResponsable: %s · Creado: %s",
            $ticket->number,
            $ticket->subject,
            $ticket->status->label(),
            $ticket->priority?->label() ?? (string) $ticket->priority,
            $ticket->currentAssignment?->user?->name ?? 'Sin asignar',
            $ticket->created_at?->format('d/m/Y H:i') ?? ''
        ), $ticket);
    }
}
