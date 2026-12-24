<?php

namespace App\Services\Chat;

use App\Actions\Chat\ChatCommand;
use App\Actions\Chat\ChatContext;
use App\Actions\Chat\ChatReply;
use App\Actions\Chat\CloseTicketCommand;
use App\Actions\Chat\CreateTicketCommand;
use App\Actions\Chat\HelpCommand;
use App\Actions\Chat\InventoryCoverageCommand;
use App\Actions\Chat\MyTicketsCommand;
use App\Actions\Chat\TicketStatusCommand;
use App\Models\ChatIdentity;
use App\Models\ChatMessage;
use App\Services\AuditLogger;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Asistente acotado de Google Chat (D083, D084, D088–D090).
 *
 * SÓLO consultas y creación/seguimiento de tickets + cobertura agregada de inventario.
 * Nunca expone finanzas/saldos, credenciales de laboratorio, tokens QR, datos de otros
 * usuarios, ni cambia planes/afiliaciones o borra datos. Nunca registra el token ni el
 * payload crudo: sólo `google_message_id`, comando normalizado y respuesta.
 */
class GoogleChatService
{
    /** Lista blanca cerrada de comandos (orden = prioridad de coincidencia). */
    private const COMMANDS = [
        HelpCommand::class,
        MyTicketsCommand::class,
        TicketStatusCommand::class,
        CreateTicketCommand::class,
        CloseTicketCommand::class,
        InventoryCoverageCommand::class,
    ];

    public function __construct(private readonly GoogleChatTokenVerifier $verifier) {}

    /**
     * Verifica que la petición provenga de Google Chat (D088). Responde 401 si no.
     *
     * - `google` (por defecto): bearer firmado por Google (JWT de proyecto o ID token OIDC).
     * - `bearer`: token compartido para un relay propio (Apps Script/proxy), comparado con
     *   hash_equals; admite el valor en claro o como `sha256:<hex>`.
     */
    public function verify(Request $request): void
    {
        $authorization = (string) $request->header('Authorization', '');
        $provided = Str::startsWith($authorization, 'Bearer ') ? trim(Str::substr($authorization, 7)) : '';

        $valid = match ((string) config('services.google_chat.auth_mode', 'google')) {
            'bearer' => $this->sharedTokenMatches($provided),
            'google' => $provided !== '' && $this->verifier->verify(
                $provided,
                (string) config('services.google_chat.audience'),
                config('services.google_chat.issuer_email') ?: null,
            ),
            default => false,
        };

        if (! $valid) {
            throw new HttpException(401, 'No autorizado.');
        }
    }

    /**
     * @param  array<string, mixed>  $payload  payload ya validado por ChatMessageRequest
     * @return array{text: string, replay: bool}
     */
    public function handle(array $payload, ?Request $request = null): array
    {
        $type = strtoupper((string) ($payload['type'] ?? 'MESSAGE'));

        if ($type === 'ADDED_TO_SPACE') {
            return ['text' => $this->resolve(HelpCommand::class)->handle(new ChatContext(null, null, $request), [])->text, 'replay' => false];
        }
        if ($type !== 'MESSAGE') {
            // REMOVED_FROM_SPACE, CARD_CLICKED, etc.: fuera del alcance del asistente.
            return ['text' => '', 'replay' => false];
        }

        $messageId = (string) ($payload['message']['name'] ?? $payload['messageId'] ?? '');
        $text = $this->normalizeText($payload);
        $externalId = $this->externalUserId($payload);

        $message = $this->claim($messageId, $externalId);
        if ($message === null) {
            $existing = ChatMessage::where('google_message_id', $messageId)->first();

            return ['text' => (string) ($existing?->response ?: 'Su mensaje ya está siendo procesado.'), 'replay' => true];
        }

        [$command, $reply, $context] = $this->dispatch($text, $externalId, $request);

        $message->update([
            'command' => $command,
            'response' => $reply->text,
            'user_id' => $context->user?->id,
            'ticket_id' => $reply->ticket?->id,
        ]);

        return ['text' => $reply->text, 'replay' => false];
    }

    /**
     * Reserva el message id (UNIQUE). null = ya existía: reintento de Google Chat,
     * que nunca vuelve a ejecutar el comando.
     */
    private function claim(string $messageId, string $externalId): ?ChatMessage
    {
        try {
            $message = ChatMessage::firstOrCreate(
                ['google_message_id' => $messageId],
                [
                    'provider' => 'google_chat',
                    'external_user_id' => $externalId !== '' ? $externalId : null,
                    'command' => '',
                    'response' => '',
                ]
            );
        } catch (UniqueConstraintViolationException) {
            return null; // carrera entre dos entregas simultáneas del mismo mensaje
        }

        return $message->wasRecentlyCreated ? $message : null;
    }

    /** @return array{0: string, 1: ChatReply, 2: ChatContext} */
    private function dispatch(string $text, string $externalId, ?Request $request): array
    {
        $identity = $externalId === '' ? null : ChatIdentity::with(['user', 'client'])
            ->where('provider', 'google_chat')
            ->where('external_user_id', $externalId)
            ->where('active', true)
            ->first();

        $user = $identity?->user?->active === false ? null : $identity?->user;
        $context = new ChatContext($user, $user ? $identity : null, $request);

        foreach (self::COMMANDS as $class) {
            $command = $this->resolve($class);
            $matches = $command->match($text);
            if ($matches === null) {
                continue;
            }

            if ($command->requiresIdentity() && $user === null) {
                return [$command->name(), $this->deny($command->name(), $context, 'Su usuario de Google Chat no está vinculado. Solicite el alta al administrador.'), $context];
            }

            if ($user !== null) {
                AuditLogger::logActor('chat.command.executed', 'chat', null, $user, ['command' => $command->name()], null, $request);
            }

            $reply = $command->handle($context, $matches);
            if ($reply->denied) {
                $this->auditDenied($command->name(), $context);
            }

            return [$command->name(), $reply, $context];
        }

        return ['desconocido', $this->deny('desconocido', $context, 'Comando no disponible. Sólo puedo consultar y crear o seguir tickets, y la cobertura de inventario. Escriba "ayuda".'), $context];
    }

    private function deny(string $command, ChatContext $context, string $text): ChatReply
    {
        $this->auditDenied($command, $context);

        return ChatReply::denied($text);
    }

    private function auditDenied(string $command, ChatContext $context): void
    {
        AuditLogger::logActor('chat.query.denied', 'chat', null, $context->user, ['command' => $command], null, $context->request);
    }

    /** @param array<string, mixed> $payload */
    private function normalizeText(array $payload): string
    {
        // argumentText = texto sin la mención al bot (espacios/grupos).
        $text = (string) ($payload['message']['argumentText'] ?? $payload['message']['text'] ?? $payload['text'] ?? '');
        $text = preg_replace('/\s+/u', ' ', trim($text)) ?? '';

        return $text === '' ? 'ayuda' : $text;
    }

    /** @param array<string, mixed> $payload */
    private function externalUserId(array $payload): string
    {
        $sender = (string) ($payload['message']['sender']['name'] ?? $payload['user']['name'] ?? $payload['sender']['name'] ?? '');

        return $sender === '' ? '' : Str::afterLast($sender, '/');
    }

    private function sharedTokenMatches(string $provided): bool
    {
        $configured = (string) config('services.google_chat.token');
        if ($configured === '' || $provided === '') {
            return false;
        }

        $expectedHash = Str::startsWith($configured, 'sha256:')
            ? strtolower(Str::after($configured, 'sha256:'))
            : hash('sha256', $configured);

        return hash_equals($expectedHash, hash('sha256', $provided));
    }

    /** @param class-string<ChatCommand> $class */
    private function resolve(string $class): ChatCommand
    {
        return app($class);
    }
}
