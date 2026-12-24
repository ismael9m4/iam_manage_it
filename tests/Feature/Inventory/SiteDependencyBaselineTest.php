<?php

namespace Tests\Feature\Inventory;

use App\Enums\ChangeStatus;
use App\Models\AuditLog;
use App\Models\Dependency;
use App\Models\Equipment;
use App\Models\InventoryBaseline;
use App\Models\InventoryBaselineEquipment;
use App\Models\Site;
use App\Services\Helpdesk\ChangeService;
use App\Services\Helpdesk\TicketService;
use App\Services\Inventory\InventoryService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;
use Tests\Feature\Phase10\Phase10TestCase;

/** Sedes, inventario inicial (baseline) y mapa de dependencias. */
class SiteDependencyBaselineTest extends Phase10TestCase
{
    public function test_site_crud_with_code_audit_and_soft_deactivation(): void
    {
        $user = $this->userWith(['sites.view', 'sites.create', 'sites.update', 'sites.delete']);
        $client = $this->client();

        $this->actingAs($user)->post(route('sites.store'), ['client_id' => $client->id])->assertSessionHasErrors('name');
        $this->actingAs($user)->post(route('sites.store'), ['name' => 'Casa central', 'client_id' => $client->id, 'address' => 'Av. 1'])
            ->assertRedirect();

        $site = Site::firstOrFail();
        $this->assertSame('SIT-000001', $site->code);
        $this->assertDatabaseHas('audit_logs', ['action' => 'sites.created', 'subject_id' => $site->id]);

        $this->actingAs($user)->get(route('sites.index'))->assertOk()->assertSee('Casa central');
        $this->actingAs($user)->get(route('sites.show', $site))->assertOk();

        $this->actingAs($user)->put(route('sites.update', $site), ['name' => 'Casa matriz', 'code' => 'OTRO'])
            ->assertSessionHasErrors('code');
        $this->actingAs($user)->put(route('sites.update', $site), ['name' => 'Casa matriz', 'active' => 1])->assertRedirect();
        $this->assertSame('Casa matriz', $site->fresh()->name);
        $this->assertSame('SIT-000001', $site->fresh()->code);

        $equipment = $this->equipment($client);
        app(InventoryService::class)->assignSite($equipment, $site, $user, 'Instalación');

        $this->actingAs($user)->delete(route('sites.destroy', $site))->assertRedirect();
        $this->assertFalse($site->fresh()->active);
        $this->assertSame($site->id, (int) $equipment->fresh()->site_id, 'desactivar no rompe relaciones');

        $this->actingAs($this->userWith(['sites.view']))->post(route('sites.store'), ['name' => 'X'])->assertForbidden();
    }

    public function test_equipment_site_change_is_audited_and_can_reference_an_approved_change(): void
    {
        $user = $this->userWith(['inventory.view', 'inventory.update', 'equipment.view']);
        $site = $this->site();
        $equipment = $this->equipment();
        $change = app(ChangeService::class)->create(['title' => 'Mudanza', 'risk' => 'low'], $user);

        $this->actingAs($user)->patch(route('equipment.site.update', $equipment), ['site_id' => $site->id])
            ->assertSessionHasErrors('reason');
        $this->actingAs($user)->patch(route('equipment.site.update', $equipment), [
            'site_id' => $site->id, 'reason' => 'Mudanza', 'change_number' => $change->number,
        ])->assertSessionHasErrors('change_number'); // pendiente, no aprobado

        app(ChangeService::class)->decide($change, ChangeStatus::Approved, $user);
        $this->actingAs($user)->patch(route('equipment.site.update', $equipment), [
            'site_id' => $site->id, 'reason' => 'Mudanza', 'change_number' => $change->number,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame($site->id, (int) $equipment->fresh()->site_id);
        $log = AuditLog::where('action', 'inventory.site_changed')->firstOrFail();
        $this->assertSame($change->number, $log->values_after['change']);
        $this->assertSame('Mudanza', $log->reason);
    }

    public function test_baseline_is_idempotent_and_frozen(): void
    {
        $actor = $this->userWith(['inventory.create']);
        $client = $this->client();
        $site = $this->site($client);
        $equipment = $this->equipment($client);
        app(InventoryService::class)->assignSite($equipment, $site, $actor, 'Alta');
        app(InventoryService::class)->assignResponsible($equipment, $actor, $actor);

        $inventory = app(InventoryService::class);
        $created = null;
        $first = $inventory->createBaseline('2026-12', $site->id, $actor, $created);
        $this->assertTrue($created);

        // Llega un activo nuevo a la sede: el baseline ya tomado NO cambia.
        $late = $this->equipment($client);
        $inventory->assignSite($late, $site, $actor, 'Alta');

        $second = $inventory->createBaseline('2026-12', $site->id, $actor, $created);
        $this->assertFalse($created);
        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, InventoryBaseline::count());
        $this->assertSame(1, InventoryBaselineEquipment::count());
        $this->assertSame(1, $second->summary['equipment']);
        $this->assertSame(1, $second->summary['with_responsible']);
        $this->assertSame($equipment->internal_code, $second->items->first()->snapshot['internal_code']);
        $this->assertSame(1, AuditLog::where('action', 'inventory.baseline_created')->count());

        $this->expectException(LogicException::class);
        $second->items->first()->update(['snapshot' => ['internal_code' => 'ALTERADO']]);
    }

    public function test_baseline_rejects_invalid_month(): void
    {
        $this->expectException(ValidationException::class);
        app(InventoryService::class)->createBaseline('2026-13', null, null);
    }

    public function test_artisan_baseline_command_is_idempotent(): void
    {
        $site = $this->site();
        $equipment = $this->equipment();
        app(InventoryService::class)->assignSite($equipment, $site, $this->userWith([]), 'Alta');

        $this->artisan('inventory:baseline', ['--site' => $site->code, '--month' => '2026-12'])
            ->expectsOutputToContain('generado: 1 activos')
            ->assertSuccessful();
        $this->artisan('inventory:baseline', ['--site' => $site->code, '--month' => '2026-12'])
            ->expectsOutputToContain('ya existía')
            ->assertSuccessful();
        $this->artisan('inventory:baseline', ['--site' => 'SIT-999999'])->assertFailed();
        $this->artisan('inventory:baseline', ['--month' => '2026-1'])->assertFailed();

        $this->assertSame(1, InventoryBaseline::count());

        $this->artisan('inventory:baseline', ['--site' => 'all', '--month' => '2026-12'])->assertSuccessful();
        $this->artisan('inventory:baseline', ['--month' => '2026-12'])->assertSuccessful(); // global
        $this->assertSame(2, InventoryBaseline::count());
    }

    public function test_dependencies_by_code_reject_self_loops_and_duplicates(): void
    {
        $user = $this->userWith(['inventory.view', 'inventory.update']);
        $server = $this->equipment();
        $site = $this->site();

        $this->actingAs($user)->post(route('inventory.dependencies.store'), [
            'source_type' => 'equipment', 'source_ref' => $server->internal_code,
            'target_type' => 'site', 'target_ref' => $site->code, 'kind' => 'hosted_on',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $dependency = Dependency::firstOrFail();
        $this->assertSame('equipment', $dependency->source_type);
        $this->assertInstanceOf(Equipment::class, $dependency->source);
        $this->assertInstanceOf(Site::class, $dependency->target);
        $this->assertSame(26, strlen($dependency->ulid));

        $this->actingAs($user)->post(route('inventory.dependencies.store'), [
            'source_type' => 'equipment', 'source_ref' => $server->internal_code,
            'target_type' => 'site', 'target_ref' => $site->code, 'kind' => 'hosted_on',
        ])->assertSessionHasErrors('target_ref');
        $this->actingAs($user)->post(route('inventory.dependencies.store'), [
            'source_type' => 'equipment', 'source_ref' => $server->internal_code,
            'target_type' => 'equipment', 'target_ref' => $server->internal_code,
        ])->assertSessionHasErrors('target_ref');
        $this->actingAs($user)->post(route('inventory.dependencies.store'), [
            'source_type' => 'equipment', 'source_ref' => 'EQ-NOPE',
            'target_type' => 'credential', 'target_ref' => 'X',
        ])->assertSessionHasErrors('target_type');
        $this->assertSame(1, Dependency::count());

        $this->actingAs($this->userWith(['inventory.view']))->delete(route('inventory.dependencies.destroy', $dependency))
            ->assertForbidden();
        $this->actingAs($user)->delete(route('inventory.dependencies.destroy', $dependency))->assertRedirect();
        $this->assertSame(0, Dependency::count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'inventory.dependency_deleted']);
    }

    public function test_dependency_map_filters_by_site_and_asset_and_builds_hierarchy(): void
    {
        $user = $this->userWith(['inventory.view', 'inventory.update']);
        $inventory = app(InventoryService::class);
        $siteA = $this->site();
        $siteB = $this->site();
        $app = $this->equipment();
        $db = $this->equipment();
        $printer = $this->equipment();
        $inventory->assignSite($app, $siteA, $user, 'Alta');
        $inventory->assignSite($db, $siteA, $user, 'Alta');
        $inventory->assignSite($printer, $siteB, $user, 'Alta');
        $ticket = app(TicketService::class)->create(['client_id' => $this->client()->id, 'subject' => 'Caída', 'site_id' => null], $user);

        $edge = fn ($st, $sid, $tt, $tid) => $inventory->createDependency([
            'source_type' => $st, 'source_id' => $sid, 'target_type' => $tt, 'target_id' => $tid,
        ], $user);
        $edge('ticket', $ticket->id, 'equipment', $app->id);   // el ticket depende de la app
        $edge('equipment', $app->id, 'equipment', $db->id);     // la app depende de la base
        $edge('equipment', $db->id, 'site', $siteA->id);        // la base vive en la sede A
        $edge('equipment', $printer->id, 'site', $siteB->id);

        $bySite = $inventory->dependencyQuery(['site_id' => $siteA->id])->get();
        $this->assertCount(3, $bySite);
        $byAsset = $inventory->dependencyQuery(['equipment_id' => $printer->id])->get();
        $this->assertCount(1, $byAsset);

        $tree = $inventory->dependencyTree($inventory->dependencyQuery([])->get());
        $root = collect($tree)->firstWhere('key', 'ticket:'.$ticket->id);
        $this->assertNotNull($root);
        $this->assertSame('Activo '.$app->internal_code, $root['children'][0]['label']);
        $this->assertSame('Activo '.$db->internal_code, $root['children'][0]['children'][0]['label']);
        $this->assertStringStartsWith('Sede '.$siteA->code, $root['children'][0]['children'][0]['children'][0]['label']);

        $this->actingAs($user)->get(route('inventory.dependencies', ['site_id' => $siteA->id]))
            ->assertOk()
            ->assertSee('Qué depende de qué')
            ->assertSee($db->internal_code)
            ->assertDontSee($printer->internal_code);
        $this->actingAs($user)->get(route('inventory.dependencies', ['equipment' => $printer->internal_code]))
            ->assertOk()
            ->assertSee($printer->internal_code)
            ->assertDontSee($db->internal_code);
    }

    public function test_dependency_cycle_is_marked_not_infinite(): void
    {
        $user = $this->userWith([]);
        $inventory = app(InventoryService::class);
        $a = $this->equipment();
        $b = $this->equipment();
        $inventory->createDependency(['source_type' => 'equipment', 'source_id' => $a->id, 'target_type' => 'equipment', 'target_id' => $b->id], $user);
        $inventory->createDependency(['source_type' => 'equipment', 'source_id' => $b->id, 'target_type' => 'equipment', 'target_id' => $a->id], $user);

        $tree = $inventory->dependencyTree($inventory->dependencyQuery([])->get());

        $this->assertCount(1, $tree);
        $this->assertTrue($tree[0]['children'][0]['children'][0]['cycle']);
    }

    public function test_dependency_page_has_no_n_plus_one(): void
    {
        $user = $this->userWith(['inventory.view', 'inventory.update']);
        $inventory = app(InventoryService::class);
        $site = $this->site();

        $countQueries = function () use ($user): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->actingAs($user)->get(route('inventory.dependencies'))->assertOk();
            $count = count(DB::getQueryLog());
            DB::disableQueryLog();

            return $count;
        };

        $add = function (int $n) use ($inventory, $site, $user) {
            for ($i = 0; $i < $n; $i++) {
                $inventory->createDependency([
                    'source_type' => 'equipment', 'source_id' => $this->equipment()->id,
                    'target_type' => 'site', 'target_id' => $site->id,
                ], $user);
            }
        };

        $add(2);
        $small = $countQueries();
        $add(15);
        $large = $countQueries();

        // Sin N+1: el número de consultas no crece con la cantidad de aristas.
        $this->assertLessThanOrEqual($small, $large, "Consultas con 2 aristas: {$small}; con 17: {$large}");
    }
}
