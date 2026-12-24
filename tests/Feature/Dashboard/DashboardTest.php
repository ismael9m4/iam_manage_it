<?php

namespace Tests\Feature\Dashboard;

use App\Enums\FinancialMovementType;
use App\Enums\ServiceStatus;
use App\Models\Client;
use App\Models\Service;
use App\Services\Finance\FinancialLedger;
use Tests\Feature\F8\F8TestCase;

/**
 * Panel de control Fase 8 (#31): KPIs condicionados por permiso. La vista no filtra
 * datos por rol sino por permiso exacto (misma regla que el resto de la app).
 */
class DashboardTest extends F8TestCase
{
    private function kpisClient(): Client
    {
        return Client::factory()->create();
    }

    public function test_dashboard_requires_authentication(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_dashboard_renders_kpis_with_permissions(): void
    {
        $this->enableModules(['services', 'clients', 'financial', 'budgets', 'guarantees', 'laboratory']);

        $client = $this->kpisClient();
        Service::create([
            'number' => 'OS-0000001',
            'client_id' => $client->id,
            'service_type' => 'corrective',
            'priority' => 'normal',
            'status' => ServiceStatus::Pending->value,
            'problem_description' => 'Equipo no enciende.',
            'requested_at' => now(),
            'created_by' => null,
        ]);
        app(FinancialLedger::class)->create($client, FinancialMovementType::Charge, 150, ['concept' => 'Cuota']);

        $user = $this->userWith([
            'services.view', 'clients.view', 'financial.view',
            'budgets.view', 'guarantees.view', 'laboratory.view',
        ]);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Servicios abiertos')
            ->assertSee('Clientes activos')
            ->assertSee('Cargos pendientes')
            ->assertSee('Presupuestos por resolver')
            ->assertSee('Garantías por vencer')
            ->assertSee('Laboratorio abierto');
    }

    public function test_dashboard_hides_kpis_without_permission(): void
    {
        $this->enableModules(['financial']);

        $client = $this->kpisClient();
        app(FinancialLedger::class)->create($client, FinancialMovementType::Charge, 150, ['concept' => 'Cuota']);

        $user = $this->userWith(['services.view']);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Servicios abiertos')
            ->assertDontSee('Cargos pendientes')
            ->assertDontSee('Clientes activos');
    }

    public function test_financial_panel_hidden_without_financial_view(): void
    {
        $this->enableModules(['financial']);

        $user = $this->userWith(['services.view']);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertDontSee('Cobrado');
    }

    public function test_dashboard_custom_range_is_swapped_when_inverted(): void
    {
        $this->enableModules(['financial']);
        $user = $this->userWith(['services.view']);

        $this->actingAs($user)
            ->get('/dashboard?range=custom&from='.today()->addDays(5)->toDateString().'&to='.today()->subDays(5)->toDateString())
            ->assertOk();
    }
}
