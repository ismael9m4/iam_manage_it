<?php

namespace Tests\Feature\Api;

use App\Models\Client;
use App\Models\DocumentSequence;
use App\Models\User;

/**
 * Escrituras financieras idempotentes vía API (Fase 8, #38, D013): el primer POST con
 * una idempotency_key crea (201, X-Idempotency-Replay: false); el replay devuelve el
 * mismo recurso en 200 con la cabecera en true. Errores de validación 422 y 404 ante
 * cliente inexistente (ULID). Refunds.idempotency_key es string (D021); charges/payments
 * usan uuid idéntico al ledger.
 */
class FinancialApiTest extends ApiTestCase
{
    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableModules(['financial', 'clients']);
        $this->client = Client::factory()->create();

        // PaymentService genera referencias PAY- vía DocumentSequence (D017).
        DocumentSequence::firstOrCreate(
            ['prefix' => 'PAY'],
            ['next_number' => 1]
        );
    }

    private function authorizedUser(): User
    {
        return $this->userWith([
            'financial.view',
            'financial.charges.create',
            'financial.payments.create',
            'financial.refunds.create',
            'clients.view',
        ]);
    }

    public function test_charge_creates_and_replays_with_same_resource(): void
    {
        $payload = [
            'client_ulid' => $this->client->ulid,
            'amount' => 150,
            'concept' => 'Servicio técnico',
            'due_date' => '2026-12-31',
            'idempotency_key' => '3f8c4a10-8c51-4f1a-9c00-100000000001',
        ];

        $first = $this->actingAsApiUser($this->authorizedUser())
            ->postJson('/api/v1/financial/charges', $payload)
            ->assertStatus(201)
            ->assertHeader('X-Idempotency-Replay', 'false');

        $ulid = $first->json('data.ulid');

        $replay = $this->postJson('/api/v1/financial/charges', $payload)
            ->assertStatus(200)
            ->assertHeader('X-Idempotency-Replay', 'true');

        $this->assertSame($ulid, $replay->json('data.ulid'));
    }

    public function test_charge_validation_returns_422(): void
    {
        $this->actingAsApiUser($this->authorizedUser())
            ->postJson('/api/v1/financial/charges', [
                'client_ulid' => $this->client->ulid,
                'amount' => 0,
                'idempotency_key' => '3f8c4a10-8c51-4f1a-9c00-100000000002',
            ])
            ->assertStatus(422)
            ->assertJsonStructure(['message', 'errors']);
    }

    public function test_charge_for_unknown_client_returns_404(): void
    {
        $this->actingAsApiUser($this->authorizedUser())
            ->postJson('/api/v1/financial/charges', [
                'client_ulid' => '01ARZ3NDEKTSV4RRFFQ69G5FAV',
                'amount' => 10,
                'concept' => 'Cuota',
                'idempotency_key' => '3f8c4a10-8c51-4f1a-9c00-100000000003',
            ])
            ->assertNotFound()
            ->assertJson(['message' => 'Recurso no encontrado.']);
    }

    public function test_payment_creates_and_replays(): void
    {
        $payload = [
            'client_ulid' => $this->client->ulid,
            'amount' => 60,
            'concept' => 'Pago parcial',
            'idempotency_key' => '3f8c4a10-8c51-4f1a-9c00-100000000101',
        ];

        $first = $this->actingAsApiUser($this->authorizedUser())
            ->postJson('/api/v1/financial/payments', $payload)
            ->assertStatus(201)
            ->assertHeader('X-Idempotency-Replay', 'false');

        $replay = $this->postJson('/api/v1/financial/payments', $payload)
            ->assertStatus(200)
            ->assertHeader('X-Idempotency-Replay', 'true');

        $this->assertSame($first->json('data.ulid'), $replay->json('data.ulid'));
    }

    public function test_refund_creates_and_replays(): void
    {
        $payload = [
            'client_ulid' => $this->client->ulid,
            'amount' => 15,
            'reason_category' => 'credit_balance',
            'reason' => 'Saldo a favor.',
            'idempotency_key' => 'demo8-refund-api-1',
        ];

        $first = $this->actingAsApiUser($this->authorizedUser())
            ->postJson('/api/v1/financial/refunds', $payload)
            ->assertStatus(201)
            ->assertHeader('X-Idempotency-Replay', 'false')
            ->assertJsonPath('status', 'pending');

        $replay = $this->postJson('/api/v1/financial/refunds', $payload)
            ->assertStatus(200)
            ->assertHeader('X-Idempotency-Replay', 'true');

        $this->assertSame($first->json('ulid'), $replay->json('ulid'));
    }

    public function test_refund_rejects_unknown_reason_category(): void
    {
        $this->actingAsApiUser($this->authorizedUser())
            ->postJson('/api/v1/financial/refunds', [
                'client_ulid' => $this->client->ulid,
                'amount' => 15,
                'reason_category' => 'no_existe',
                'reason' => 'Prueba.',
                'idempotency_key' => 'demo8-refund-api-2',
            ])
            ->assertStatus(422);
    }

    public function test_movements_index_filters_by_type(): void
    {
        $this->actingAsApiUser($this->authorizedUser())
            ->getJson('/api/v1/financial/movements?type=charge')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta']);
    }
}
