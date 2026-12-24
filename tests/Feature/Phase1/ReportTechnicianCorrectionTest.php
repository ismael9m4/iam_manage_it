<?php

namespace Tests\Feature\Phase1;

use App\Models\Client;
use App\Models\Organization;
use App\Models\Service;
use App\Models\ServiceAssignment;
use App\Models\Specialist;
use App\Models\User;
use App\Services\Reports\ReportService;

/**
 * POST-F9 #9: reporte de servicios — la columna técnico se agrega al FINAL de la fila,
 * preservando $row[5] (Estado) para el resumen de abiertos (vista existente y exportador).
 */
class ReportTechnicianCorrectionTest extends Phase1TestCase
{
    public function test_services_report_appends_technician_at_end(): void
    {
        $client = Client::factory()->create();
        $technician = Specialist::factory()->create(['first_name' => 'Tec', 'last_name' => 'Prueba']);
        $service = Service::factory()->create(['client_id' => $client->id, 'status' => 'in_progress']);

        $org = Organization::firstOrCreate(
            ['tax_id' => '20-12345678-9'],
            ['name' => 'Test Org', 'active' => true]
        );
        $user = User::create([
            'organization_id' => $org->id,
            'name' => 'Asignador',
            'email' => 'asignador@example.com',
            'password' => 'password',
            'active' => true,
        ]);

        ServiceAssignment::create([
            'service_id' => $service->id,
            'specialist_id' => $technician->id,
            'assigned_by' => $user->id,
            'assigned_at' => now(),
        ]);

        $report = app(ReportService::class)->run('services', [
            'from' => null,
            'to' => null,
            'status' => 'all',
            'type' => 'all',
        ], 100);

        $this->assertSame('Técnico', $report['headers'][8]);
        $this->assertArrayHasKey(8, $report['rows'][0]);
        $this->assertSame('Tec Prueba', $report['rows'][0][8]);
        // $row[5] sigue siendo el Estado (resumen "abiertos" y layout existente).
        $this->assertSame('En curso', $report['rows'][0][5]);
    }

    public function test_services_report_shows_empty_technician_without_assignment(): void
    {
        $client = Client::factory()->create();
        $service = Service::factory()->create(['client_id' => $client->id, 'status' => 'pending']);

        $report = app(ReportService::class)->run('services', [
            'from' => null,
            'to' => null,
            'status' => 'all',
            'type' => 'all',
        ], 100);

        $this->assertSame('', $report['rows'][0][8]);
        $this->assertSame('Pendiente', $report['rows'][0][5]);
    }

    public function test_services_report_summary_matches_row_state(): void
    {
        $client = Client::factory()->create();
        Service::factory()->create(['client_id' => $client->id, 'status' => 'finished']);
        Service::factory()->create(['client_id' => $client->id, 'status' => 'in_progress']);

        $report = app(ReportService::class)->run('services', [
            'from' => null,
            'to' => null,
            'status' => 'all',
            'type' => 'all',
        ], 100);

        $this->assertSame(2, (int) $report['summary']['total']);
        $this->assertSame(1, (int) $report['summary']['abiertos']);
    }
}
