<?php

namespace Tests\Feature\Chat;

use App\Enums\TicketStatus;
use App\Models\AuditLog;
use App\Models\ChatIdentity;
use App\Models\ChatMessage;
use App\Models\Module;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Chat\GoogleChatTokenVerifier;
use App\Services\Helpdesk\TicketService;
use App\Services\Inventory\InventoryService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Phase10\Phase10TestCase;

/**
 * Webhook acotado de Google Chat (D083, D084, D088–D090): autenticación oficial
 * por bearer firmado por Google, mapeo de identidades, idempotencia, alcance
 * propio, comandos prohibidos y auditoría.
 */
class GoogleChatTest extends Phase10TestCase
{
    private const ENDPOINT = '/api/v1/chat/google-chat';

    private const PROJECT_NUMBER = '123456789012';

    private const KID = 'test-key-1';

    /** @var \OpenSSLAsymmetricKey */
    private $privateKey;

    private string $certificate;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();

        [$this->privateKey, $this->certificate] = $this->keyPair();
        Http::preventStrayRequests();
        Http::fake([
            GoogleChatTokenVerifier::CHAT_CERTS_URL => Http::response([self::KID => $this->certificate], 200, ['Cache-Control' => 'public, max-age=3600']),
            GoogleChatTokenVerifier::OIDC_CERTS_URL => Http::response([self::KID => $this->certificate], 200),
        ]);

        config([
            'services.google_chat.auth_mode' => 'google',
            'services.google_chat.audience' => self::PROJECT_NUMBER,
            'services.google_chat.issuer_email' => null,
            'services.google_chat.token' => null,
        ]);
    }

    // ---------------------------------------------------------------- helpers

    /** @return array{0: \OpenSSLAsymmetricKey, 1: string} */
    private function keyPair(): array
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $csr = openssl_csr_new(['commonName' => 'chat-test'], $key, ['digest_alg' => 'sha256']);
        $cert = openssl_csr_sign($csr, null, $key, 1, ['digest_alg' => 'sha256']);
        openssl_x509_export($cert, $pem);

        return [$key, $pem];
    }

    private function b64(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    /** @param array<string, mixed> $claims */
    private function jwt(array $claims = [], array $header = [], $key = null): string
    {
        $header = array_merge(['alg' => 'RS256', 'typ' => 'JWT', 'kid' => self::KID], $header);
        $claims = array_merge([
            'iss' => GoogleChatTokenVerifier::CHAT_ISSUER,
            'aud' => self::PROJECT_NUMBER,
            'iat' => time() - 10,
            'exp' => time() + 3600,
        ], $claims);

        $signingInput = $this->b64(json_encode($header)).'.'.$this->b64(json_encode($claims));
        openssl_sign($signingInput, $signature, $key ?? $this->privateKey, OPENSSL_ALGO_SHA256);

        return $signingInput.'.'.$this->b64($signature);
    }

    /** @return array<string, mixed> */
    private function message(string $text, string $messageId = 'spaces/AAA/messages/001', string $sender = 'chat-user-1'): array
    {
        return [
            'type' => 'MESSAGE',
            'message' => [
                'name' => $messageId,
                'text' => $text,
                'sender' => ['name' => 'users/'.$sender],
            ],
        ];
    }

    private function send(array $payload, ?string $token = null): TestResponse
    {
        return $this->withHeaders(['Authorization' => 'Bearer '.($token ?? $this->jwt())])
            ->postJson(self::ENDPOINT, $payload);
    }

    private static int $seq = 0;

    private function say(string $text, string $sender = 'chat-user-1'): TestResponse
    {
        return $this->send($this->message($text, 'spaces/AAA/messages/'.(++self::$seq), $sender));
    }

    /** @param array<int, string> $permissions */
    private function linkedUser(array $permissions, ?int $clientId = null, string $externalId = 'chat-user-1', string $role = 'operator', bool $exact = false): User
    {
        $user = $this->userWith($permissions, $role, $exact);
        ChatIdentity::create([
            'provider' => 'google_chat',
            'external_user_id' => $externalId,
            'user_id' => $user->id,
            'client_id' => $clientId,
            'active' => true,
        ]);

        return $user;
    }

    // ---------------------------------------------------------- authentication

    public function test_missing_or_invalid_tokens_are_rejected_with_401(): void
    {
        $other = $this->keyPair()[0];
        $invalid = [
            'sin token' => null,
            'basura' => 'abc.def.ghi',
            'firma de otra clave' => $this->jwt([], [], $other),
            'vencido' => $this->jwt(['exp' => time() - 3600]),
            'otra audiencia' => $this->jwt(['aud' => '999']),
            'otro emisor' => $this->jwt(['iss' => 'attacker@example.com']),
            'kid desconocido' => $this->jwt([], ['kid' => 'otro']),
            'alg none' => $this->b64(json_encode(['alg' => 'none', 'kid' => self::KID])).'.'.$this->b64(json_encode(['iss' => GoogleChatTokenVerifier::CHAT_ISSUER, 'aud' => self::PROJECT_NUMBER, 'exp' => time() + 60])).'.',
        ];

        foreach ($invalid as $case => $token) {
            $request = $token === null
                ? $this->postJson(self::ENDPOINT, $this->message('ayuda'))
                : $this->send($this->message('ayuda'), $token);

            $request->assertStatus(401)->assertExactJson(['message' => 'No autorizado.']);
            $this->assertSame(0, ChatMessage::count(), "caso: {$case}");
        }
    }

    public function test_authentication_runs_before_payload_validation(): void
    {
        $this->withHeaders(['Authorization' => 'Bearer x'])->postJson(self::ENDPOINT, ['message' => ['text' => str_repeat('a', 9000)]])
            ->assertStatus(401);
    }

    public function test_valid_project_number_jwt_is_accepted_and_certs_are_cached(): void
    {
        $this->say('ayuda')->assertOk()->assertJsonPath('text', fn ($text) => str_contains($text, 'mis tickets'));
        $this->say('ayuda')->assertOk();

        Http::assertSentCount(1); // certificados cacheados según Cache-Control
    }

    public function test_oidc_id_token_mode_with_endpoint_audience(): void
    {
        $audience = 'https://helpdesk.example.com/api/v1/chat/google-chat';
        config(['services.google_chat.audience' => $audience]);
        $idToken = fn (array $claims = []) => $this->jwt(array_merge([
            'iss' => 'https://accounts.google.com',
            'aud' => $audience,
            'email' => GoogleChatTokenVerifier::CHAT_ISSUER,
            'email_verified' => true,
        ], $claims));

        $this->send($this->message('ayuda', 'm-oidc-1'), $idToken())->assertOk();
        $this->send($this->message('ayuda', 'm-oidc-2'), $idToken(['email' => 'otro@gserviceaccount.com']))->assertStatus(401);
        $this->send($this->message('ayuda', 'm-oidc-3'), $idToken(['email_verified' => false]))->assertStatus(401);

        // Complemento de Workspace: email de la cuenta de servicio del proyecto.
        config(['services.google_chat.issuer_email' => 'service-1@gcp-sa-gsuiteaddons.iam.gserviceaccount.com']);
        $this->send($this->message('ayuda', 'm-oidc-4'), $idToken(['email' => 'service-1@gcp-sa-gsuiteaddons.iam.gserviceaccount.com']))->assertOk();
    }

    public function test_shared_bearer_relay_mode_plain_and_hashed(): void
    {
        config(['services.google_chat.auth_mode' => 'bearer', 'services.google_chat.token' => 'relay-secret']);
        $this->send($this->message('ayuda', 'b-1'), 'relay-secret')->assertOk();
        $this->send($this->message('ayuda', 'b-2'), 'otro')->assertStatus(401);

        config(['services.google_chat.token' => 'sha256:'.hash('sha256', 'relay-secret')]);
        $this->send($this->message('ayuda', 'b-3'), 'relay-secret')->assertOk();

        config(['services.google_chat.token' => '']);
        $this->send($this->message('ayuda', 'b-4'), '')->assertStatus(401);
    }

    public function test_unconfigured_audience_fails_closed(): void
    {
        config(['services.google_chat.audience' => '']);
        $this->say('ayuda')->assertStatus(401);
    }

    public function test_module_disabled_blocks_endpoint_without_deleting_data(): void
    {
        $this->linkedUser(['tickets.view']);
        Module::where('key', 'chat')->update(['enabled' => false]);

        $this->say('ayuda')->assertForbidden();
        $this->assertSame(1, ChatIdentity::count());
    }

    // ------------------------------------------------------------- behaviour

    public function test_help_works_without_mapping_and_lifecycle_events(): void
    {
        $this->say('AYUDA', 'desconocido')->assertOk()->assertJsonPath('text', fn ($t) => str_contains($t, 'ticket nuevo'));
        $this->send(['type' => 'ADDED_TO_SPACE'])->assertOk()->assertJsonPath('text', fn ($t) => str_contains($t, 'ayuda'));
        $this->send(['type' => 'REMOVED_FROM_SPACE'])->assertOk()->assertExactJson([]);
    }

    public function test_message_without_id_is_rejected(): void
    {
        $this->send(['type' => 'MESSAGE', 'message' => ['text' => 'mis tickets']])
            ->assertStatus(422)
            ->assertJsonValidationErrors('message.name');
    }

    public function test_unmapped_or_inactive_sender_is_denied_and_audited(): void
    {
        $this->say('mis tickets', 'nadie')->assertOk()->assertJsonPath('text', fn ($t) => str_contains($t, 'no está vinculado'));

        $user = $this->linkedUser(['tickets.view'], null, 'inactivo');
        ChatIdentity::where('external_user_id', 'inactivo')->update(['active' => false]);
        $this->say('mis tickets', 'inactivo')->assertJsonPath('text', fn ($t) => str_contains($t, 'no está vinculado'));

        $this->assertSame(2, AuditLog::where('action', 'chat.query.denied')->count());
        $this->assertNotNull($user);
    }

    public function test_my_tickets_lists_only_own_tickets(): void
    {
        $client = $this->client();
        $user = $this->linkedUser(['tickets.view', 'tickets.create']);
        $someoneElse = $this->userWith(['tickets.view', 'tickets.create', 'tickets.assign']);
        $tickets = app(TicketService::class);

        $mine = $tickets->create(['client_id' => $client->id, 'subject' => 'MIO creado'], $user);
        $assigned = $tickets->create(['client_id' => $this->client()->id, 'subject' => 'ASIGNADO a mí'], $someoneElse);
        $tickets->assign($assigned, $user, $someoneElse);
        $foreign = $tickets->create(['client_id' => $this->client()->id, 'subject' => 'AJENO secreto'], $someoneElse);

        $text = $this->say('mis tickets')->assertOk()->json('text');

        $this->assertStringContainsString($mine->number, $text);
        $this->assertStringContainsString($assigned->number, $text);
        $this->assertStringNotContainsString($foreign->number, $text);
        $this->assertStringNotContainsString('AJENO', $text);
    }

    public function test_ticket_status_only_for_own_tickets(): void
    {
        $user = $this->linkedUser(['tickets.view', 'tickets.create']);
        $other = $this->userWith(['tickets.create']);
        $mine = app(TicketService::class)->create(['client_id' => $this->client()->id, 'subject' => 'Mi impresora'], $user);
        $foreign = app(TicketService::class)->create(['client_id' => $this->client()->id, 'subject' => 'Ajeno'], $other);

        $this->say('ticket estado '.strtolower($mine->number))->assertOk()
            ->assertJsonPath('text', fn ($t) => str_contains($t, 'Mi impresora') && str_contains($t, 'Estado: Nuevo'));
        $this->say('ticket estado '.$foreign->number)->assertOk()
            ->assertJsonPath('text', 'Ticket no encontrado o sin permiso para verlo.');
        $this->say('ticket estado TKT-999999')->assertOk()
            ->assertJsonPath('text', 'Ticket no encontrado o sin permiso para verlo.');
    }

    public function test_creates_ticket_for_mapped_client_and_replay_is_idempotent(): void
    {
        $client = $this->client();
        $user = $this->linkedUser(['tickets.view', 'tickets.create'], $client->id);
        $payload = $this->message('ticket nuevo No enciende el monitor | Sala de reuniones 2', 'spaces/AAA/messages/dup');

        $first = $this->send($payload)->assertOk()->json('text');
        $second = $this->send($payload)->assertOk()->json('text');

        $this->assertSame($first, $second);
        $this->assertSame(1, Ticket::count());
        $this->assertSame(1, ChatMessage::count());

        $ticket = Ticket::firstOrFail();
        $this->assertStringContainsString($ticket->number, $first);
        $this->assertSame('No enciende el monitor', $ticket->subject);
        $this->assertSame('Sala de reuniones 2', $ticket->description);
        $this->assertSame('google_chat', $ticket->source);
        $this->assertSame($client->id, (int) $ticket->client_id);
        $this->assertSame($user->id, (int) $ticket->created_by);
        $this->assertSame($ticket->id, (int) ChatMessage::first()->ticket_id);
        $this->assertSame(1, AuditLog::where('action', 'chat.ticket.created')->where('subject_id', $ticket->id)->count());
    }

    public function test_ticket_creation_requires_mapping_permission_and_subject(): void
    {
        $this->linkedUser(['tickets.view', 'tickets.create'], null, 'sin-cliente');
        $this->say('ticket nuevo Algo', 'sin-cliente')->assertJsonPath('text', fn ($t) => str_contains($t, 'no tiene un cliente asociado'));

        $this->linkedUser(['tickets.view'], $this->client()->id, 'sin-permiso');
        $this->say('ticket nuevo Algo', 'sin-permiso')->assertJsonPath('text', 'No tiene permiso para crear tickets.');

        $this->linkedUser(['tickets.create'], $this->client()->id, 'sin-asunto');
        $this->say('ticket nuevo  | solo descripción', 'sin-asunto')->assertJsonPath('text', fn ($t) => str_contains($t, 'Debe indicar un asunto'));

        $this->assertSame(0, Ticket::count());
        $this->assertSame(3, AuditLog::where('action', 'chat.query.denied')->count());
    }

    public function test_close_ticket_requires_permission_and_records_event(): void
    {
        $client = $this->client();
        $closer = $this->linkedUser(['tickets.view', 'tickets.create', 'tickets.update', 'tickets.assign', 'tickets.close'], $client->id);
        $tickets = app(TicketService::class);
        $ticket = $tickets->create(['client_id' => $client->id, 'subject' => 'A cerrar'], $closer);

        $this->say('ticket cerrar '.$ticket->number)->assertJsonPath('text', fn ($t) => str_contains($t, 'cuando está resuelto'));

        foreach ([TicketStatus::Assigned, TicketStatus::InProgress, TicketStatus::Resolved] as $status) {
            $tickets->changeStatus($ticket, $status, $closer);
        }

        $this->linkedUser(['tickets.view'], $client->id, 'sin-cierre');
        $this->say('ticket cerrar '.$ticket->number, 'sin-cierre')->assertJsonPath('text', 'Ticket no encontrado o sin permiso para cerrarlo.');
        $this->assertSame(TicketStatus::Resolved, $ticket->fresh()->status);

        $this->say('ticket cerrar '.$ticket->number)->assertJsonPath('text', "Ticket {$ticket->number} cerrado.");
        $this->assertSame(TicketStatus::Closed, $ticket->fresh()->status);
        $this->assertDatabaseHas('ticket_events', ['ticket_id' => $ticket->id, 'event_type' => 'status_changed', 'to_value' => 'closed']);
        $this->assertSame(1, AuditLog::where('action', 'chat.ticket.status_changed')->where('subject_id', $ticket->id)->count());
    }

    public function test_inventory_coverage_returns_only_aggregates(): void
    {
        $user = $this->linkedUser(['inventory.view']);
        $equipment = $this->equipment();
        app(InventoryService::class)->assignResponsible($equipment, $user, $user);
        app(InventoryService::class)->recordDetection(['detected_at' => '2026-12-02 10:00:00', 'raw_identifier' => 'RAW-SECRETO', 'equipment_id' => $equipment->id], $user);
        app(InventoryService::class)->recordDetection(['detected_at' => '2026-12-03 10:00:00', 'raw_identifier' => 'OTRO'], $user);

        $text = $this->say('inventario cobertura 2026-12')->assertOk()->json('text');

        $this->assertStringContainsString('2026-12: 50,00%', $text);
        $this->assertStringContainsString('1 de 2', $text);
        $this->assertStringNotContainsString('RAW-SECRETO', $text);
        $this->assertStringNotContainsString($user->name, $text);

        $this->linkedUser(['tickets.view'], null, 'sin-inventario');
        $this->say('inventario cobertura', 'sin-inventario')->assertJsonPath('text', 'No tiene permiso para consultar inventario.');
    }

    public function test_argument_text_ignores_bot_mention(): void
    {
        $this->linkedUser(['tickets.view']);
        $payload = $this->message('@Mesa de ayuda mis tickets', 'mention-1');
        $payload['message']['argumentText'] = ' mis tickets';

        $this->send($payload)->assertOk()->assertJsonPath('text', 'No tiene tickets abiertos.');
    }

    public function test_forbidden_commands_get_a_bounded_answer_without_leaks(): void
    {
        $user = $this->linkedUser(['tickets.view', 'tickets.create', 'tickets.delete', 'financial.view', 'laboratory.view', 'equipment.view'], $this->client()->id);
        $ticket = app(TicketService::class)->create(['client_id' => $this->client()->id, 'subject' => 'Vigente'], $user);

        $forbidden = [
            'saldo del cliente',
            'deuda morosidad',
            'credenciales laboratorio',
            'qr token EQ-0000001',
            'activo EQ-0000001',
            'cambiar plan afiliación',
            'borrar ticket '.$ticket->number,
            'ticket borrar '.$ticket->number,
            'usuarios',
            'mis tickets; drop table tickets',
        ];

        foreach ($forbidden as $command) {
            $text = $this->say($command)->assertOk()->json('text');
            $this->assertStringStartsWith('Comando no disponible.', $text, $command);
            foreach (['$', 'saldo', 'contraseña', 'password', 'token', 'qr/'] as $leak) {
                $this->assertStringNotContainsStringIgnoringCase($leak, str_replace('Comando no disponible.', '', $text), $command);
            }
        }

        $this->assertNotNull($ticket->fresh(), 'nada se borra');
        $this->assertSame(count($forbidden), AuditLog::where('action', 'chat.query.denied')->count());
    }

    public function test_tokens_and_raw_payload_are_never_persisted(): void
    {
        $token = $this->jwt();
        $this->linkedUser(['tickets.view', 'tickets.create'], $this->client()->id);

        $this->withHeaders(['Authorization' => 'Bearer '.$token])
            ->postJson(self::ENDPOINT, $this->message('ticket nuevo Payload privado XYZ | cuerpo-secreto', 'priv-1'))
            ->assertOk();

        $signature = substr($token, strrpos($token, '.') + 1, 20);
        foreach (AuditLog::all() as $log) {
            $serialized = json_encode($log->toArray());
            $this->assertStringNotContainsString($signature, $serialized);
            $this->assertStringNotContainsString('cuerpo-secreto', $serialized);
        }
        $stored = json_encode(ChatMessage::firstOrFail()->toArray());
        $this->assertStringNotContainsString($signature, $stored);
        $this->assertStringNotContainsString('cuerpo-secreto', $stored);
    }

    public function test_api_errors_do_not_expose_stack_traces(): void
    {
        $response = $this->send(['type' => 'MESSAGE', 'message' => ['name' => str_repeat('x', 300)]]);

        $response->assertStatus(422);
        $this->assertArrayNotHasKey('trace', $response->json());
        $this->assertArrayNotHasKey('exception', $response->json());
    }
}
