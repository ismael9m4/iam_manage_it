<?php

namespace App\Actions\Chat;

class HelpCommand implements ChatCommand
{
    public function name(): string
    {
        return 'ayuda';
    }

    public function match(string $text): ?array
    {
        return preg_match('/^\/?ayuda$/iu', $text) ? [] : null;
    }

    public function requiresIdentity(): bool
    {
        return false;
    }

    public function handle(ChatContext $context, array $matches): ChatReply
    {
        return ChatReply::ok(implode("\n", [
            'Asistente de mesa de ayuda e inventario. Comandos disponibles:',
            '• ayuda',
            '• mis tickets',
            '• ticket estado TKT-000001',
            '• ticket nuevo <asunto> | <descripción>',
            '• ticket cerrar TKT-000001',
            '• inventario cobertura [YYYY-MM]',
        ]));
    }
}
