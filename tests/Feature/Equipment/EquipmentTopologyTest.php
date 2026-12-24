<?php

namespace Tests\Feature\Equipment;

use App\Models\AuditLog;
use App\Models\Equipment;
use App\Services\EquipmentTopologyService;

/**
 * F9-F — Jerarquía de red (PHASE-9-DESIGN-REVIEW §10, opción A).
 * parent_id self-FK + EquipmentTopologyService con anti-ciclo (directo e indirecto).
 * Autorización por EquipmentPolicy (equipment.update); el filtro NO vive solo en la UI.
 */
class EquipmentTopologyTest extends EquipmentTestCase
{
    private function node(): Equipment
    {
        return Equipment::factory()->create(['equipment_type_id' => $this->equipmentType()->id]);
    }

    private function topology(): EquipmentTopologyService
    {
        return app(EquipmentTopologyService::class);
    }

    public function test_set_parent_links_and_audits(): void
    {
        $parent = $this->node();
        $child = $this->node();
        $user = $this->userWith(['equipment.update']);

        $this->topology()->setParent($child, $parent, $user, 'Router principal');

        $this->assertSame($parent->id, $child->fresh()->parent_id);

        $audit = AuditLog::where('action', 'equipment.parent_changed')->where('subject_id', $child->id)->first();
        $this->assertNotNull($audit);
        $this->assertNull($audit->values_before['parent_id']);
        $this->assertSame($parent->id, $audit->values_after['parent_id']);
    }

    public function test_remove_parent_unlinks(): void
    {
        $parent = $this->node();
        $child = $this->node();
        $this->topology()->setParent($child, $parent);

        $this->topology()->removeParent($child);

        $this->assertNull($child->fresh()->parent_id);
    }

    public function test_move_relinks_subtree_under_new_parent(): void
    {
        $root = $this->node();
        $a = $this->node();
        $b = $this->node();
        $c = $this->node();

        $this->topology()->setParent($a, $root);
        $this->topology()->setParent($b, $a);
        $this->topology()->setParent($c, $b);

        $newRoot = $this->node();
        $this->topology()->move($b, $newRoot);

        $this->assertSame($newRoot->id, $b->fresh()->parent_id);
        $this->assertSame($b->id, $c->fresh()->parent_id);
    }

    public function test_self_parent_is_rejected(): void
    {
        $eq = $this->node();

        $this->expectException(\LogicException::class);
        $this->topology()->setParent($eq, $eq);
    }

    public function test_direct_cycle_is_rejected(): void
    {
        $a = $this->node();
        $b = $this->node();

        $this->topology()->setParent($b, $a);

        $this->expectException(\LogicException::class);
        $this->topology()->setParent($a, $b);
    }

    public function test_indirect_cycle_is_rejected(): void
    {
        $a = $this->node();
        $b = $this->node();
        $c = $this->node();

        $this->topology()->setParent($b, $a);
        $this->topology()->setParent($c, $b);

        // A -> B -> C ... y se intenta A -> C: crearía el ciclo A -> C -> B -> A.
        $this->expectException(\LogicException::class);
        $this->topology()->setParent($a, $c);
    }

    public function test_descendant_ids_returns_whole_subtree(): void
    {
        $a = $this->node();
        $b = $this->node();
        $c = $this->node();
        $this->topology()->setParent($b, $a);
        $this->topology()->setParent($c, $b);

        $ids = $this->topology()->descendantIds($a);

        $this->assertContains($b->id, $ids);
        $this->assertContains($c->id, $ids);
        $this->assertNotContains($a->id, $ids);
    }

    public function test_get_tree_builds_hierarchy(): void
    {
        $rootA = $this->node();
        $rootB = $this->node();
        $child = $this->node();
        $grandchild = $this->node();

        $this->topology()->setParent($child, $rootA);
        $this->topology()->setParent($grandchild, $child);

        $tree = $this->topology()->getTree();

        $codes = $tree->pluck('internal_code');
        $this->assertContains($rootA->internal_code, $codes);
        $this->assertContains($rootB->internal_code, $codes);

        $rootA = $tree->firstWhere('id', $rootA->id);
        $this->assertSame($child->id, $rootA->children->first()->id);
        $this->assertSame($grandchild->id, $rootA->children->first()->children->first()->id);
    }

    public function test_parent_cannot_be_retired_or_trashed(): void
    {
        $child = $this->node();
        $parent = $this->node();
        $parent->delete();

        $trashed = Equipment::withTrashed()->find($parent->id);

        $this->expectException(\LogicException::class);
        $this->topology()->validate($child, $trashed);
    }

    public function test_assign_parent_requires_update_permission(): void
    {
        $user = $this->userWith(['equipment.view']);
        $parent = $this->node();
        $child = $this->node();

        $this->actingAs($user)
            ->post(route('equipment.parent.set', $child), ['parent_equipment_id' => $parent->ulid])
            ->assertForbidden();

        $editor = $this->userWith(['equipment.view', 'equipment.update']);
        $this->actingAs($editor)
            ->post(route('equipment.parent.set', $child), ['parent_equipment_id' => $parent->ulid])
            ->assertFound();

        $this->assertSame($parent->id, $child->fresh()->parent_id);
    }

    public function test_remove_parent_requires_update_permission(): void
    {
        $editor = $this->userWith(['equipment.update']);
        $parent = $this->node();
        $child = $this->node();
        $this->topology()->setParent($child, $parent);

        $viewer = $this->userWith(['equipment.view'], 'equip-viewer');
        $response = $this->actingAs($viewer)
            ->delete(route('equipment.parent.remove', $child));
        $response->assertForbidden();

        $this->actingAs($editor)
            ->delete(route('equipment.parent.remove', $child))
            ->assertFound();

        $this->assertNull($child->fresh()->parent_id);
    }

    public function test_tree_page_requires_view_permission_and_renders(): void
    {
        $outsider = $this->userWith([], 'outsider');
        $this->actingAs($outsider)->get(route('equipment.tree'))->assertForbidden();

        $user = $this->userWith(['equipment.view']);
        $root = $this->node();
        $child = $this->node();
        $this->topology()->setParent($child, $root);

        $this->actingAs($user)
            ->get(route('equipment.tree'))
            ->assertOk()
            ->assertSee('Red de equipos')
            ->assertSee($root->internal_code)
            ->assertSee($child->internal_code);
    }

    public function test_cycle_rejection_works_via_http_too(): void
    {
        $editor = $this->userWith(['equipment.view', 'equipment.update']);
        $a = $this->node();
        $b = $this->node();
        $this->topology()->setParent($b, $a);

        $this->actingAs($editor)
            ->post(route('equipment.parent.set', $a), ['parent_equipment_id' => $b->ulid]);

        // El intento de ciclo se rechaza y el vínculo original queda intacto.
        $this->assertSame($a->id, $b->fresh()->parent_id);
        $this->assertNull($a->fresh()->parent_id);
    }
}
