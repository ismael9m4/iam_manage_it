<?php

namespace App\Actions\Chat;

/** Un comando permitido del asistente acotado (D084). */
interface ChatCommand
{
    /** Nombre estable del comando (se guarda en chat_messages.command y auditoría). */
    public function name(): string;

    /**
     * @return array<int, string>|null coincidencias si el texto corresponde al comando.
     */
    public function match(string $text): ?array;

    /** ¿El comando exige identidad vinculada? */
    public function requiresIdentity(): bool;

    /** @param array<int, string> $matches */
    public function handle(ChatContext $context, array $matches): ChatReply;
}
