<?php

namespace App\Actions\Chat;

use App\Models\Ticket;

/** Respuesta de un comando de chat (texto simple compatible con Google Chat, D090). */
final class ChatReply
{
    public function __construct(
        public readonly string $text,
        public readonly bool $denied = false,
        public readonly ?Ticket $ticket = null,
    ) {}

    public static function ok(string $text, ?Ticket $ticket = null): self
    {
        return new self($text, false, $ticket);
    }

    public static function denied(string $text): self
    {
        return new self($text, true);
    }
}
