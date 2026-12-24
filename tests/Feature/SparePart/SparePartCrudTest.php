<?php

namespace Tests\Feature\SparePart;

use App\Models\BudgetItem;
use App\Models\SparePart;
use App\Models\Supplier;
use App\Models\User;

class SparePartCrudTest extends SparePartTestCase
{
    private function manager(): User
    {
        return $this->userWith(['spare_parts.view', 'spare_parts.create', 'spare_parts.update', 'spare_parts.delete']);
    }

    public function test_create_spare_part(): void
    {
        $user = $this->manager();

        $this->actingAs($user)
            ->post(route('spare_parts.store'), $this->sparePartPayload())
            ->assertRedirect();

        $part = SparePart::firstWhere('code', 'REP-TEST-01');
        $this->assertNotNull($part);
        $this->assertEquals('Repuesto de prueba', $part->name);
        $this->assertTrue($part->active);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'spare_parts.create',
            'module' => 'spare_parts',
            'subject_id' => $part->id,
            'user_id' => $user->id,
        ]);
    }

    public function test_code_is_uppercased_and_unique(): void
    {
        $first = $this->sparePart()->refresh();
        $this->actingAs($this->manager())
            ->post(route('spare_parts.store'), $this->sparePartPayload(['code' => $first->code]))
            ->assertSessionHasErrors('code');

        $this->actingAs($this->manager())
            ->post(route('spare_parts.store'), $this->sparePartPayload(['code' => 'rep-dup-01']))
            ->assertRedirect();

        $this->assertNotNull(SparePart::where('code', 'REP-DUP-01')->first());
    }

    public function test_update_spare_part(): void
    {
        $user = $this->manager();
        $part = $this->sparePart();

        $this->actingAs($user)
            ->put(route('spare_parts.update', $part), [
                'name' => 'Repuesto renombrado',
                'price' => 9000,
            ])
            ->assertRedirect(route('spare_parts.show', $part));

        $part->refresh();
        $this->assertSame('Repuesto renombrado', $part->name);
        $this->assertEquals(9000, (float) $part->price);
    }

    public function test_delete_spare_part_when_unreferenced(): void
    {
        $user = $this->manager();
        $part = $this->sparePart();

        $this->actingAs($user)
            ->delete(route('spare_parts.destroy', $part))
            ->assertRedirect(route('spare_parts.index'));

        $this->assertDatabaseMissing('spare_parts', ['id' => $part->id]);
    }

    public function test_delete_spare_part_blocked_when_referenced_by_budget(): void
    {
        $user = $this->manager();
        $part = $this->sparePart();
        $budget = $this->budget();
        BudgetItem::create([
            'budget_id' => $budget->id,
            'kind' => 'spare_part',
            'spare_part_id' => $part->id,
            'description' => $part->name,
            'quantity' => 1,
            'unit_price' => $part->price,
            'discount_pct' => 0,
            'line_total' => $part->price,
        ]);

        $this->actingAs($user)
            ->delete(route('spare_parts.destroy', $part))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('spare_parts', ['id' => $part->id]);
    }

    public function test_baja_logica_keeps_traceability(): void
    {
        $user = $this->manager();
        $part = $this->sparePart();
        $budget = $this->budget();
        BudgetItem::create([
            'budget_id' => $budget->id,
            'kind' => 'spare_part',
            'spare_part_id' => $part->id,
            'description' => $part->name,
            'quantity' => 1,
            'unit_price' => $part->price,
            'discount_pct' => 0,
            'line_total' => $part->price,
        ]);

        $this->actingAs($user)
            ->put(route('spare_parts.update', $part), ['active' => false])
            ->assertRedirect();

        $this->assertFalse($part->fresh()->active);
        $this->assertDatabaseHas('budget_items', ['id' => BudgetItem::firstWhere('spare_part_id', $part->id)->id]);

        // La descripción snapshot NO cambia con la baja (inmutabilidad del presupuesto).
        $this->assertSame($part->name, BudgetItem::firstWhere('spare_part_id', $part->id)->description);
    }

    public function test_supplier_crud(): void
    {
        $user = $this->manager();

        $this->actingAs($user)->post(route('spare_parts.suppliers.store'), $this->supplierPayload())
            ->assertRedirect();
        $supplier = Supplier::firstWhere('name', 'Proveedor Test S.A.');
        $this->assertNotNull($supplier);

        $this->actingAs($user)->put(route('spare_parts.suppliers.update', $supplier), ['phone' => '+54 11 6666-0199'])
            ->assertRedirect(route('spare_parts.suppliers.show', $supplier));
        $this->assertSame('+54 11 6666-0199', $supplier->fresh()->phone);
    }

    public function test_delete_supplier_blocked_when_spares_reference_it(): void
    {
        $user = $this->manager();
        $supplier = $this->supplier();
        $this->sparePart()->update(['supplier_id' => $supplier->id]);

        $this->actingAs($user)
            ->delete(route('spare_parts.suppliers.destroy', $supplier))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('suppliers', ['id' => $supplier->id]);
    }
}
