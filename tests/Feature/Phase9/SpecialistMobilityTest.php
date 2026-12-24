<?php

namespace Tests\Feature\Phase9;

use App\Models\Specialist;

/**
 * F9-D: specialists.has_mobility (boolean) — checkbox "Tiene movilidad".
 * Ausencia del checkbox (unchecked) se normaliza a false vía prepareForValidation,
 * separado del campo `mobile` (teléfono). No reutiliza mobile.
 */
class SpecialistMobilityTest extends Phase9TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->enableModules(['specialists']);
    }

    public function test_create_with_mobility_checked_persists_true(): void
    {
        $this->actingAs($this->userWith(['specialists.create']));

        $this->post(route('specialists.store'), [
            'first_name' => 'Técnico',
            'last_name' => 'Técnico Movil',
            'phone' => '011-4555-0000',
            'has_mobility' => '1',
        ])->assertRedirect(route('specialists.index'));

        $this->assertDatabaseHas('specialists', ['has_mobility' => true]);
    }

    public function test_create_without_mobility_is_false(): void
    {
        $this->actingAs($this->userWith(['specialists.create']));

        $this->post(route('specialists.store'), [
            'first_name' => 'Sin',
            'last_name' => 'Sin Movilidad',
            'phone' => '011-4555-0001',
        ])->assertRedirect(route('specialists.index'));

        $this->assertDatabaseHas('specialists', ['has_mobility' => false]);
    }

    public function test_create_mobility_does_not_reuse_mobile_field(): void
    {
        $this->actingAs($this->userWith(['specialists.create']));

        $this->post(route('specialists.store'), [
            'first_name' => 'Con',
            'last_name' => 'Con Celular',
            'mobile' => '+54 9 11 5555 0000',
            'has_mobility' => '1',
        ])->assertRedirect(route('specialists.index'));

        $specialist = Specialist::where('last_name', 'Con Celular')->first();
        $this->assertTrue($specialist->has_mobility);
        $this->assertSame('+54 9 11 5555 0000', $specialist->mobile);
    }

    public function test_update_toggles_false_to_true(): void
    {
        $this->actingAs($this->userWith(['specialists.update']));

        $specialist = Specialist::factory()->create(['has_mobility' => false]);

        $this->put(route('specialists.update', $specialist), [
            'first_name' => $specialist->first_name,
            'last_name' => $specialist->last_name,
            'phone' => $specialist->phone,
            'has_mobility' => '1',
        ])->assertRedirect(route('specialists.show', $specialist));

        $this->assertTrue($specialist->refresh()->has_mobility);
    }

    public function test_update_unchecked_checkbox_sets_false(): void
    {
        $this->actingAs($this->userWith(['specialists.update']));

        $specialist = Specialist::factory()->create(['has_mobility' => true]);

        // El navegador no envía el checkbox desmarcado: ausencia === false.
        $this->put(route('specialists.update', $specialist), [
            'first_name' => $specialist->first_name,
            'last_name' => $specialist->last_name,
            'phone' => $specialist->phone,
        ])->assertRedirect(route('specialists.show', $specialist));

        $this->assertFalse($specialist->refresh()->has_mobility);
    }

    public function test_update_keeps_mobility_true_when_checked(): void
    {
        $this->actingAs($this->userWith(['specialists.update']));

        $specialist = Specialist::factory()->create(['has_mobility' => true]);

        $this->put(route('specialists.update', $specialist), [
            'first_name' => $specialist->first_name,
            'last_name' => $specialist->last_name,
            'phone' => $specialist->phone,
            'has_mobility' => '1',
        ])->assertRedirect(route('specialists.show', $specialist));

        $this->assertTrue($specialist->refresh()->has_mobility);
    }

    public function test_store_requires_create_permission(): void
    {
        $this->actingAs($this->userWith(['specialists.view']));

        $this->post(route('specialists.store'), ['last_name' => 'Prohibido'])->assertForbidden();
    }

    public function test_update_requires_update_permission(): void
    {
        $this->actingAs($this->userWith(['specialists.view']));

        $specialist = Specialist::factory()->create();

        $this->put(route('specialists.update', $specialist), ['last_name' => 'X'])->assertForbidden();
    }

    public function test_factory_defaults_mobility_to_false(): void
    {
        $specialist = Specialist::factory()->create();

        $this->assertFalse($specialist->has_mobility);
    }
}
