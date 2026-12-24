<?php

namespace Tests\Feature\Inventory;

use App\Models\EquipmentResponsibility;
use App\Models\Service;
use App\Services\Inventory\InventoryService;
use App\Services\Reports\ReportService;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Phase10\Phase10TestCase;

/** Inventario mensual (activos, servicios, sedes y responsables por mes YYYY-MM). */
class InventoryMonthlyReportTest extends Phase10TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->enableModules(['reports']);
        Carbon::setTestNow('2026-12-20 12:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * Noviembre: 1 activo con responsable y 1 servicio.
     * Diciembre: llega un 2.º activo, el responsable del 1.º se retira y hay 1 detección cubierta.
     *
     * @return array<string, mixed>
     */
    private function scenario(): array
    {
        $actor = $this->userWith(['inventory.update']);
        $client = $this->client();
        $site = $this->site($client);
        $site->forceFill(['created_at' => '2026-10-01 00:00:00'])->save();
        $inventory = app(InventoryService::class);

        Carbon::setTestNow('2026-11-05 09:00:00');
        $first = $this->equipment($client);
        $inventory->assignSite($first, $site, $actor, 'Alta');
        $inventory->assignResponsible($first, $actor, $actor);
        Service::factory()->create(['client_id' => $client->id, 'site_id' => $site->id, 'requested_at' => '2026-11-10 10:00:00']);

        Carbon::setTestNow('2026-12-03 09:00:00');
        $second = $this->equipment($client);
        $inventory->assignSite($second, $site, $actor, 'Alta');
        $inventory->assignResponsible($second, $actor, $actor);
        $inventory->recordDetection(['detected_at' => '2026-12-04 10:00:00', 'raw_identifier' => 'D1', 'equipment_id' => $second->id, 'site_id' => $site->id, 'client_id' => $client->id], $actor);
        Carbon::setTestNow('2026-12-10 09:00:00');
        $inventory->unassignResponsible($first, $actor, 'Licencia');

        Carbon::setTestNow('2026-12-20 12:00:00');

        return compact('actor', 'client', 'site', 'first', 'second');
    }

    public function test_month_end_snapshot_uses_append_only_history(): void
    {
        $this->scenario();
        $rows = app(InventoryService::class)->monthly(['from' => '2026-11-01', 'to' => '2026-12-31'])->keyBy(0);

        // [Mes, Activos, Con responsable, Servicios, Sedes, Responsables, Detectados, Identificados, Cubiertos, %]
        $this->assertSame(['2026-11', '1', '1', '1', '1', '1', '0', '0', '0', '0,00%'], $rows['2026-11']);
        $this->assertSame(['2026-12', '2', '1', '0', '1', '1', '1', '1', '1', '100,00%'], $rows['2026-12']);

        // El cierre de noviembre no cambia aunque hoy se retire al responsable (histórico intacto).
        $this->assertSame(2, EquipmentResponsibility::count());
    }

    public function test_month_filter_and_site_client_filters(): void
    {
        $data = $this->scenario();
        $reports = app(ReportService::class);

        $onlyNovember = $reports->run('inventory_monthly', $reports->normalizeFilters('inventory_monthly', ['month' => '2026-11']));
        $this->assertCount(1, $onlyNovember['rows']);
        $this->assertSame('2026-11', $onlyNovember['rows']->first()[0]);
        $this->assertSame('Activos', $onlyNovember['headers'][1]);
        $this->assertSame(1, $onlyNovember['summary']['meses']);

        $otherSite = $this->site();
        $bySite = $reports->run('inventory_monthly', $reports->normalizeFilters('inventory_monthly', [
            'month' => '2026-12', 'site_id' => (string) $otherSite->id,
        ]));
        $this->assertSame('0', $bySite['rows']->first()[1], 'otra sede no tiene activos');

        $byClient = $reports->run('inventory_monthly', $reports->normalizeFilters('inventory_monthly', [
            'month' => '2026-12', 'client_id' => (string) $data['client']->id,
        ]));
        $this->assertSame('2', $byClient['rows']->first()[1]);

        $invalid = $reports->normalizeFilters('inventory_monthly', ['month' => '2026-13', 'site_id' => 'abc']);
        $this->assertSame('', $invalid['month']);
        $this->assertSame('', $invalid['site_id']);
    }

    public function test_range_validation(): void
    {
        $this->expectException(ValidationException::class);
        app(InventoryService::class)->monthly(['from' => '2026-12-01', 'to' => '2026-01-01']);
    }

    public function test_range_is_capped(): void
    {
        $this->expectException(ValidationException::class);
        app(InventoryService::class)->monthly(['from' => '2020-01-01', 'to' => '2026-12-31']);
    }

    public function test_csv_export_has_bom_and_semicolons_and_pdf_is_generated(): void
    {
        $this->scenario();
        $user = $this->userWith(['inventory.view', 'reports.view', 'reports.export']);

        $csv = $this->actingAs($user)->get(route('reports.export', ['report' => 'inventory_monthly', 'format' => 'csv', 'month' => '2026-12']));
        $csv->assertOk();
        $content = $csv->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString('Mes;Activos;"Activos con responsable";Servicios', $content);
        $this->assertStringContainsString('2026-12;2;1;0;1;1;1;1;1;100,00%', $content);

        $pdf = $this->actingAs($user)->get(route('reports.export', ['report' => 'inventory_monthly', 'format' => 'pdf', 'month' => '2026-12']));
        $pdf->assertOk();
        $this->assertSame('application/pdf', $pdf->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $this->assertDatabaseHas('audit_logs', ['action' => 'reports.exported']);
    }

    public function test_permissions(): void
    {
        $this->scenario();

        // Sin inventory.view no se ve ni exporta el reporte de inventario.
        $reportsOnly = $this->userWith(['reports.view', 'reports.export']);
        $this->actingAs($reportsOnly)->get(route('reports.export', ['report' => 'inventory_monthly', 'format' => 'csv']))->assertForbidden();
        $this->actingAs($reportsOnly)->get(route('reports.index', ['report' => 'inventory_monthly']))->assertOk()->assertDontSee('Activos con responsable');

        // Ver sí, exportar no.
        $viewer = $this->userWith(['inventory.view', 'reports.view']);
        $this->actingAs($viewer)->get(route('reports.index', ['report' => 'inventory_monthly', 'month' => '2026-12']))
            ->assertOk()
            ->assertSee('Activos con responsable');
        $this->actingAs($viewer)->get(route('reports.export', ['report' => 'inventory_monthly', 'format' => 'csv']))->assertForbidden();
    }
}
