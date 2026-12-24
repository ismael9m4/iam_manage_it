<?php

namespace Tests\Feature\Reports;

use App\Enums\FinancialMovementType;
use App\Enums\ServiceStatus;
use App\Enums\ServiceType;
use App\Models\Client;
use App\Models\Service;
use App\Services\Finance\FinancialLedger;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\Feature\F8\F8TestCase;

/**
 * Reportes Fase 8 (#32): preview + filtros + exportación CSV/PDF. Autorización por
 * ReportPolicy: reports.view + permiso del módulo fuente (vista) y reports.export
 * adicional (exportación).
 */
class ReportTest extends F8TestCase
{
    private function servicesClient(): Client
    {
        return Client::factory()->create();
    }

    private function service(string $number, Client $client, ServiceStatus $status, array $extra = []): Service
    {
        return Service::create([
            'number' => $number,
            'client_id' => $client->id,
            'service_type' => ServiceType::Corrective,
            'priority' => 'normal',
            'status' => $status->value,
            'problem_description' => 'Diagnóstico de demostración.',
            'requested_at' => now(),
            'created_by' => null,
            ...$extra,
        ]);
    }

    public function test_reports_index_renders_with_permissions(): void
    {
        $this->enableModules(['reports', 'services', 'clients', 'financial', 'equipment', 'laboratory', 'budgets', 'guarantees']);
        $user = $this->userWith([
            'reports.view', 'reports.export',
            'services.view', 'clients.view', 'financial.view', 'equipment.view',
            'laboratory.view', 'budgets.view', 'guarantees.view',
        ]);

        $this->actingAs($user)
            ->get('/reports')
            ->assertOk()
            ->assertSee('Servicios')
            ->assertSee('Clientes')
            ->assertSee('Laboratorio');
    }

    public function test_report_preview_renders_rows_and_numbers(): void
    {
        $this->enableModules(['reports', 'services']);
        $user = $this->userWith(['reports.view', 'services.view']);

        $client = $this->servicesClient();
        $this->service('OS-0000001', $client, ServiceStatus::Pending);

        $this->actingAs($user)
            ->get('/reports?report=services')
            ->assertOk()
            ->assertSee('OS-0000001')
            ->assertSee($client->displayName());
    }

    public function test_report_preview_filters_by_status(): void
    {
        $this->enableModules(['reports', 'services']);
        $user = $this->userWith(['reports.view', 'services.view']);

        $client = $this->servicesClient();
        $open = $this->service('OS-0000001', $client, ServiceStatus::Pending);
        $closed = $this->service('OS-0000002', $client, ServiceStatus::Finished, [
            'finished_at' => now(),
            'summary_for_history' => 'Trabajo finalizado.',
        ]);

        $this->actingAs($user)
            ->get('/reports?report=services&status=finished')
            ->assertOk()
            ->assertSee($closed->number)
            ->assertDontSee($open->number);
    }

    public function test_report_hidden_for_module_without_permission(): void
    {
        $this->enableModules(['reports', 'services']);
        $user = $this->userWith(['reports.view']); // sin services.view

        $client = $this->servicesClient();
        $this->service('OS-0000001', $client, ServiceStatus::Pending);

        $this->actingAs($user)
            ->get('/reports?report=services')
            ->assertOk()
            ->assertDontSee('OS-0000001');
    }

    public function test_csv_export_contains_header_and_rows(): void
    {
        $this->enableModules(['reports', 'services']);
        $user = $this->userWith(['reports.view', 'reports.export', 'services.view']);

        $client = $this->servicesClient();
        $this->service('OS-0000001', $client, ServiceStatus::Pending);

        $response = $this->actingAs($user)
            ->get('/reports/export?report=services&format=csv');

        $response->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $this->assertInstanceOf(StreamedResponse::class, $response->baseResponse);
        ob_start();
        $response->baseResponse->sendContent();
        $content = (string) ob_get_clean();

        $this->assertStringContainsString('OS-0000001', $content);
        $this->assertStringContainsString('Fecha solicitud', $content);
    }

    public function test_pdf_export_returns_pdf(): void
    {
        $this->enableModules(['reports', 'financial']);
        $user = $this->userWith(['reports.view', 'reports.export', 'financial.view']);

        $client = Client::factory()->create();
        app(FinancialLedger::class)->create($client, FinancialMovementType::Charge, 150, ['concept' => 'Cuota']);

        $response = $this->actingAs($user)
            ->get('/reports/export?report=financial&format=pdf');

        $response->assertOk();
        $this->assertStringStartsWith('application/pdf', $response->headers->get('Content-Type', ''));
    }

    public function test_export_forbidden_without_reports_export(): void
    {
        $this->enableModules(['reports', 'services']);
        $user = $this->userWith(['reports.view', 'services.view']); // sin reports.export

        $this->actingAs($user)
            ->get('/reports/export?report=services&format=csv')
            ->assertForbidden();
    }

    public function test_export_rejects_invalid_report(): void
    {
        $this->enableModules(['reports', 'services']);
        $user = $this->userWith(['reports.view', 'reports.export', 'services.view']);

        $this->actingAs($user)
            ->get('/reports/export?report=inexistente&format=csv')
            ->assertStatus(422);
    }
}
