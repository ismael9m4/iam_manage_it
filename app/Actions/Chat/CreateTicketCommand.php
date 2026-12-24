<?php

namespace App\Actions\Chat;

use App\Enums\TicketPriority;
use App\Models\Ticket;
use App\Services\AuditLogger;
use App\Services\Helpdesk\TicketService;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CreateTicketCommand implements ChatCommand
{
    public function __construct(private readonly TicketService $tickets) {}

    public function name(): string
    {
        return 'ticket_nuevo';
    }

    public function match(string $text): ?array
    {
        if (! preg_match('/^ticket\s+nuevo(?:\s+(.*))?$/isu', $text, $m)) {
            return null;
        }

        $parts = explode('|', $m[1] ?? '', 2);

        return [trim($parts[0]), isset($parts[1]) ? trim($parts[1]) : ''];
    }

    public function requiresIdentity(): bool
    {
        return true;
    }

    public function handle(ChatContext $context, array $matches): ChatReply
    {
        if (! $context->user->can('create', Ticket::class)) {
            return ChatReply::denied('No tiene permiso para crear tickets.');
        }
        if (! $context->identity?->client_id) {
            return ChatReply::denied('Su identidad de chat no tiene un cliente asociado; no se puede crear el ticket.');
        }

        [$subject, $description] = $matches;
        $validator = Validator::make(
            ['subject' => $subject, 'description' => $description],
            ['subject' => ['required', 'string', 'min:3', 'max:255'], 'description' => ['nullable', 'string', 'max:4000']],
            [
                'subject.required' => 'Debe indicar un asunto: ticket nuevo <asunto> | <descripción>',
                'subject.min' => 'El asunto debe tener al menos 3 caracteres.',
                'subject.max' => 'El asunto no puede superar 255 caracteres.',
            ]
        );
        if ($validator->fails()) {
            return ChatReply::denied($validator->errors()->first());
        }

        try {
            $ticket = $this->tickets->create([
                'client_id' => $context->identity->client_id,
                'subject' => $subject,
                'description' => $description !== '' ? $description : null,
                'priority' => TicketPriority::Normal->value,
            ], $context->user, 'google_chat');
        } catch (ValidationException) {
            return ChatReply::denied('No se pudo crear el ticket con los datos indicados.');
        }

        AuditLogger::logActor('chat.ticket.created', 'chat', $ticket, $context->user, [
            'number' => $ticket->number,
        ], null, $context->request);

        return ChatReply::ok("Ticket creado: {$ticket->number} · {$ticket->subject}", $ticket);
    }
}
