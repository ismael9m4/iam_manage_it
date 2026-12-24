<?php

namespace Tests\Feature\SparePart;

use App\Models\User;

class SparePartViewsRenderTest extends SparePartTestCase
{
    private function viewer(): User
    {
        return $this->userWith(['spare_parts.view']);
    }

    private function editor(): User
    {
        return $this->userWith(['spare_parts.view', 'spare_parts.create', 'spare_parts.update']);
    }

    public function test_index_renders(): void
    {
        $this->sparePart();

        $this->actingAs($this->viewer())
            ->get(route('spare_parts.index'))
            ->assertOk()
            ->assertSee('Código')
            ->assertSee('Categoría');
    }

    public function test_create_renders_for_allowed_user(): void
    {
        $this->actingAs($this->editor())
            ->get(route('spare_parts.create'))
            ->assertOk()
            ->assertSee('Nuevo repuesto');
    }

    public function test_show_renders(): void
    {
        $part = $this->sparePart();

        $this->actingAs($this->viewer())
            ->get(route('spare_parts.show', $part))
            ->assertOk()
            ->assertSee($part->code)
            ->assertSee($part->name);
    }

    public function test_edit_renders(): void
    {
        $part = $this->sparePart();

        $this->actingAs($this->editor())
            ->get(route('spare_parts.edit', $part))
            ->assertOk()
            ->assertSee('Guardar cambios');
    }

    public function test_suppliers_index_and_create_render(): void
    {
        $this->supplier();

        $this->actingAs($this->viewer())
            ->get(route('spare_parts.suppliers.index'))
            ->assertOk()
            ->assertSee('Proveedores');

        $this->actingAs($this->editor())
            ->get(route('spare_parts.suppliers.create'))
            ->assertOk()
            ->assertSee('Nuevo proveedor');
    }

    public function test_supplier_show_renders(): void
    {
        $supplier = $this->supplier();

        $this->actingAs($this->viewer())
            ->get(route('spare_parts.suppliers.show', $supplier))
            ->assertOk()
            ->assertSee($supplier->name);
    }
}
