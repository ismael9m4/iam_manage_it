<?php

namespace Tests\Feature\Api;

use App\Enums\FinancialMovementType;
use App\Models\Client;
use App\Models\User;
use App\Services\Finance\FinancialLedger;

/**
 * Recursos de la API v1 (#38): listados paginados + filtros, resolución por ULID
 * (404 ante inexistente o formato inválido), RBAC 403 por permiso y cuenta corriente
 * sin filtración cruzada entre clientes.
 */
class ResourceApiTest extends ApiTestCase
{
    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableModules(['clients', 'financial', 'services', 'equipment', 'laboratory', 'budgets', 'affiliations']);
        $this->client = Client::factory()->create();
    }

    private function authorizedUser(): User
    {
        $user = $this->userWith(['clients.view', 'financial.view']);

        return $user;
    }

    public function test_clients_index_is_paginated(): void
    {
        Client::factory()->count(3)->create();

        $this->actingAsApiUser($this->authorizedUser())
            ->getJson('/api/v1/clients')
            ->assertOk()
            ->assertJsonStructure(['data', 'links', 'meta' => ['current_page', 'total']])
            ->assertJsonPath('meta.total', 4);
    }

    public function test_clients_index_filters_by_q(): void
    {
        Client::factory()->create(['type' => 'company', 'company_name' => 'Zapata S.A.', 'cuit' => '30-71111111-4']);

        $this->actingAsApiUser($this->authorizedUser())
            ->getJson('/api/v1/clients?q=zapata')
            ->assertOk()
            ->assertJsonPath('meta.total', 1);
    }

    public function test_client_show_by_ulid(): void
    {
        $this->actingAsApiUser($this->authorizedUser())
            ->getJson('/api/v1/clients/'.$this->client->ulid)
            ->assertOk()
            ->assertJsonPath('data.ulid', $this->client->ulid);
    }

    public function test_client_show_rejects_invalid_ulid_format(): void
    {
        $this->actingAsApiUser($this->authorizedUser())
            ->getJson('/api/v1/clients/not-a-ulid')
            ->assertNotFound()
            ->assertJson(['message' => 'Recurso no encontrado.']);
    }

    public function test_client_show_404_for_unknown_ulid(): void
    {
        $this->actingAsApiUser($this->authorizedUser())
            ->getJson('/api/v1/clients/01ARZ3NDEKTSV4RRFFQ69G5FAV')
            ->assertNotFound()
            ->assertJson(['message' => 'Recurso no encontrado.']);
    }

    public function test_statement_returns_only_that_clients_movements(): void
    {
        app(FinancialLedger::class)->create($this->client, FinancialMovementType::Charge, 150, ['concept' => 'Cuota']);

        $other = Client::factory()->create();
        app(FinancialLedger::class)->create($other, FinancialMovementType::Charge, 999, ['concept' => 'De otro']);

        $this->actingAsApiUser($this->authorizedUser())
            ->getJson('/api/v1/clients/'.$this->client->ulid.'/statement')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.client.ulid', $this->client->ulid);
    }

    public function test_services_index_forbidden_without_permission(): void
    {
        $user = $this->userWith(['clients.view']); // sin services.view

        $this->actingAsApiUser($user)
            ->getJson('/api/v1/services')
            ->assertForbidden();
    }

    public function test_statement_forbidden_without_financial_view(): void
    {
        $user = $this->userWith(['clients.view']); // sin financial.view

        $this->actingAsApiUser($user)
            ->getJson('/api/v1/clients/'.$this->client->ulid.'/statement')
            ->assertForbidden();
    }

    public function test_plans_index_requires_affiliations_module_and_permission(): void
    {
        $user = $this->userWith(['affiliations.view']);

        $this->actingAsApiUser($user)
            ->getJson('/api/v1/plans')
            ->assertOk()
            ->assertJsonStructure(['data']);
    }
}
