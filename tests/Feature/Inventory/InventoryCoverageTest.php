<?php

namespace Tests\Feature\Inventory;

use App\Models\Equipment;
use App\Models\EquipmentResponsibility;
use App\Models\InventoryDetection;
use App\Models\Module;
use App\Services\Inventory\InventoryService;
use App\Services\Reports\ReportService;
use Illuminate\Validation\ValidationException;
use LogicException;
use Tests\Feature\Phase10\Phase10TestCase;

/**
 * Cobertura = detecciones con equipo identificado Y responsable vigente / detecciones del período (D077).
 */
class InventoryCoverageTest extends Phase10TestCase
{
    private InventoryService $inventory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->inventory = app(InventoryService::class);
    }

    /** @return array{from: string, to: string} */
    private function period(): array
    {
        return ['from' => '2026-12-01', 'to' => '2026-12-31'];
    }

    private function detect(?Equipment $equipment = null, string $raw = 'MAC-00:11', string $at = '2026-12-10 10:00:00'): InventoryDetection
    {
        return $this->inventory->recordDetection([
            'detected_at' => $at,
            'raw_identifier' => $raw,
            'equipment_id' => $equipment?->id,
        ], $this->userWith(['inventory.create']));
    }

    public function test_zero_of_one_is_zero_percent(): void
    {
        $this->detect(null, 'SIN-IDENTIFICAR');

        $summary = $this->inventory->coverageSummary($this->period());

        $this->assertSame(['total' => 1, 'identified' => 0, 'covered' => 0, 'percent' => 0.0], $summary);
    }

    public function test_identified_without_responsible_is_not_covered(): void
    {
        $this->detect($this->equipment());

        $summary = $this->inventory->coverageSummary($this->period());

        $this->assertSame(1, $summary['identified']);
        $this->assertSame(0, $summary['covered']);
        $this->assertSame(0.0, $summary['percent']);
    }

    public function test_one_of_two_is_fifty_and_two_of_two_is_hundred(): void
    {
        $actor = $this->userWith(['inventory.update']);
        $a = $this->equipment();
        $b = $this->equipment();
        $this->inventory->assignResponsible($a, $actor, $actor);
        $this->detect($a, 'A');
        $this->detect($b, 'B');

        $this->assertSame(50.0, $this->inventory->coverageSummary($this->period())['percent']);

        $this->inventory->assignResponsible($b, $actor, $actor);
        $summary = $this->inventory->coverageSummary($this->period());
        $this->assertSame(2, $summary['covered']);
        $this->assertSame(100.0, $summary['percent']);

        // La versión con filas usa exactamente la misma fórmula.
        $full = $this->inventory->coverage($this->period());
        $this->assertSame(100.0, $full['percent']);
        $this->assertCount(2, $full['rows']);
    }

    public function test_removing_responsible_recalculates_and_preserves_history(): void
    {
        $actor = $this->userWith(['inventory.update']);
        $equipment = $this->equipment();
        $this->inventory->assignResponsible($equipment, $actor, $actor, 'Alta');
        $this->detect($equipment);
        $this->assertSame(100.0, $this->inventory->coverageSummary($this->period())['percent']);

        $this->inventory->unassignResponsible($equipment, $actor, 'Se fue de la empresa');

        $this->assertSame(0.0, $this->inventory->coverageSummary($this->period())['percent']);
        $rows = EquipmentResponsibility::where('equipment_id', $equipment->id)->get();
        $this->assertCount(1, $rows, 'la responsabilidad no se borra');
        $this->assertNotNull($rows->first()->unassigned_at);
        $this->assertSame('Se fue de la empresa', $rows->first()->reason);
        $this->assertDatabaseHas('audit_logs', ['action' => 'inventory.responsible_unassigned', 'subject_id' => $equipment->id]);
    }

    public function test_reassignment_keeps_single_current_responsible(): void
    {
        $actor = $this->userWith(['inventory.update']);
        $equipment = $this->equipment();
        $first = $this->userWith([]);
        $second = $this->userWith([]);

        $this->inventory->assignResponsible($equipment, $first, $actor);
        $this->inventory->assignResponsible($equipment, $second, $actor);

        $this->assertSame(2, $equipment->responsibilities()->count());
        $this->assertSame(1, $equipment->responsibilities()->whereNull('unassigned_at')->count());
        $this->assertSame($second->id, (int) $equipment->fresh()->currentResponsibility->user_id);
        $this->assertSame([$equipment->id], Equipment::withCurrentResponsible()->pluck('id')->all());
    }

    public function test_period_filter_excludes_other_months(): void
    {
        $this->detect(null, 'NOV', '2026-11-30 23:59:00');
        $this->detect(null, 'DIC', '2026-12-01 00:00:00');

        $this->assertSame(1, $this->inventory->coverageSummary($this->period())['total']);
    }

    public function test_detection_is_identified_once_and_never_rewritten(): void
    {
        $detection = $this->detect(null, 'SERIAL-XYZ');
        $equipment = $this->equipment();
        $other = $this->equipment();
        $actor = $this->userWith([]);

        $this->inventory->identify($detection, $equipment, $actor);
        $this->assertSame($equipment->id, (int) $detection->fresh()->equipment_id);
        $this->assertSame([$equipment->id], Equipment::identified()->pluck('id')->all());

        try {
            $this->inventory->identify($detection->fresh(), $other, $actor);
            $this->fail('No debe poder reidentificarse con otro activo.');
        } catch (ValidationException) {
        }

        $this->expectException(LogicException::class);
        $detection->fresh()->update(['raw_identifier' => 'REESCRITO']);
    }

    public function test_detection_web_flow_validates_and_identifies_by_code(): void
    {
        $user = $this->userWith(['inventory.view', 'inventory.create', 'inventory.update']);
        $equipment = $this->equipment();

        $this->actingAs($user)->post(route('inventory.detections.store'), ['source' => 'manual'])
            ->assertSessionHasErrors('raw_identifier');
        $this->actingAs($user)->post(route('inventory.detections.store'), ['source' => 'bluetooth', 'raw_identifier' => 'X'])
            ->assertSessionHasErrors('source');
        $this->actingAs($user)->post(route('inventory.detections.store'), ['source' => 'scan', 'raw_identifier' => 'SN-123'])
            ->assertRedirect();

        $detection = InventoryDetection::firstOrFail();
        $this->assertSame(26, strlen($detection->ulid));

        $this->actingAs($user)->patch(route('inventory.detections.identify', $detection), ['equipment_code' => 'NO-EXISTE'])
            ->assertSessionHasErrors('equipment_code');
        $this->actingAs($user)->patch(route('inventory.detections.identify', $detection), ['equipment_code' => $equipment->internal_code])
            ->assertRedirect();

        $this->assertSame($equipment->id, (int) $detection->fresh()->equipment_id);
        $this->actingAs($user)->get(route('inventory.detections'))->assertOk()->assertSee('SN-123');
        $this->actingAs($user)->patch('/inventory/detections/'.$detection->id.'/identify', ['equipment_code' => $equipment->internal_code])
            ->assertNotFound();
    }

    public function test_coverage_report_filters_and_csv_export(): void
    {
        $user = $this->userWith(['inventory.view', 'reports.view', 'reports.export']);
        $this->enableModules(['reports']);
        $client = $this->client();
        $site = $this->site($client);
        $equipment = $this->equipment($client);
        $this->inventory->assignResponsible($equipment, $user, $user);
        $this->inventory->recordDetection([
            'detected_at' => '2026-12-05 08:00:00', 'raw_identifier' => 'EN-SEDE', 'equipment_id' => $equipment->id,
            'site_id' => $site->id, 'client_id' => $client->id,
        ], $user);
        $this->detect(null, 'OTRA-SEDE');

        $report = app(ReportService::class)->run('inventory_coverage', app(ReportService::class)->normalizeFilters('inventory_coverage', [
            'from' => '2026-12-01', 'to' => '2026-12-31', 'site_id' => (string) $site->id,
        ]));
        $this->assertSame(1, $report['summary']['total']);
        $this->assertSame('100.00%', $report['summary']['cobertura']);
        $this->assertSame($equipment->internal_code, $report['rows']->first()[4]);

        $byResponsible = app(ReportService::class)->run('inventory_coverage', app(ReportService::class)->normalizeFilters('inventory_coverage', [
            'from' => '2026-12-01', 'to' => '2026-12-31', 'responsible_user_id' => (string) $user->id,
        ]));
        $this->assertSame(1, $byResponsible['summary']['total']);

        $response = $this->actingAs($user)->get(route('reports.export', [
            'report' => 'inventory_coverage', 'format' => 'csv', 'from' => '2026-12-01', 'to' => '2026-12-31',
        ]));
        $response->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('Identificado;Cubierto', $csv);
        $this->assertStringContainsString('EN-SEDE', $csv);
    }

    public function test_inventory_module_disabled_blocks_routes_and_reports(): void
    {
        $user = $this->userWith(['inventory.view', 'reports.view', 'reports.export']);
        $this->enableModules(['reports']);
        Module::where('key', 'inventory')->update(['enabled' => false]);
        $this->detect(null, 'SIGUE-AHI');

        $this->actingAs($user)->get(route('inventory.index'))->assertForbidden();
        $this->actingAs($user)->get(route('inventory.dependencies'))->assertForbidden();
        $this->actingAs($user)->get(route('reports.export', ['report' => 'inventory_coverage', 'format' => 'csv']))->assertForbidden();
        $this->assertSame(1, InventoryDetection::count(), 'los datos se conservan');
    }

    public function test_responsible_routes_require_inventory_permission(): void
    {
        $equipment = $this->equipment();
        $viewer = $this->userWith(['inventory.view', 'equipment.update']);

        $this->actingAs($viewer)->post(route('equipment.responsible.assign', $equipment), ['user_id' => $viewer->id])
            ->assertForbidden();

        $editor = $this->userWith(['inventory.view', 'inventory.update']);
        $this->actingAs($editor)->post(route('equipment.responsible.assign', $equipment), ['user_id' => $editor->id, 'reason' => 'Alta'])
            ->assertRedirect();
        $this->assertSame($editor->id, (int) $equipment->fresh()->currentResponsibility->user_id);
        $this->assertDatabaseHas('audit_logs', ['action' => 'inventory.responsible_assigned', 'subject_id' => $equipment->id]);
    }
}
