<?php

namespace Tests\Feature\Phase1;

use App\Models\Specialist;
use App\Services\SpecialistService;

/**
 * POST-F9 #6: datos mínimos del técnico.
 * - first_name obligatorio (request + BD NOT NULL).
 * - Al menos un medio de contacto (phone O mobile): request (withValidator) + servicio + CHECK PG.
 * - Factory determinística para no romper el seed demo ni el CHECK en PostgreSQL.
 */
class SpecialistCorrectionTest extends Phase1TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->enableModules(['specialists']);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'first_name' => 'Juan',
            'last_name' => 'Pérez',
            'phone' => '+5491122223333',
            'status' => 'active',
        ], $overrides);
    }

    public function test_store_requires_first_name(): void
    {
        $user = $this->userWith(['specialists.view', 'specialists.create']);

        $this->actingAs($user)
            ->post(route('specialists.store'), $this->payload(['first_name' => '']))
            ->assertSessionHasErrors('first_name');
    }

    public function test_store_requires_at_least_one_contact(): void
    {
        $user = $this->userWith(['specialists.view', 'specialists.create']);

        $this->actingAs($user)
            ->post(route('specialists.store'), $this->payload(['phone' => '', 'mobile' => '']))
            ->assertSessionHasErrors('contact');
    }

    public function test_store_accepts_phone_only(): void
    {
        $user = $this->userWith(['specialists.view', 'specialists.create']);

        $this->actingAs($user)
            ->post(route('specialists.store'), $this->payload(['phone' => '+5491100000000', 'mobile' => '']))
            ->assertRedirect()
            ->assertSessionHas('success');
    }

    public function test_store_accepts_mobile_only(): void
    {
        $user = $this->userWith(['specialists.view', 'specialists.create']);

        $this->actingAs($user)
            ->post(route('specialists.store'), $this->payload(['phone' => '', 'mobile' => '+5491111111111']))
            ->assertRedirect()
            ->assertSessionHas('success');
    }

    public function test_update_requires_at_least_one_contact(): void
    {
        $user = $this->userWith(['specialists.view', 'specialists.update']);
        $specialist = Specialist::factory()->create();

        $this->actingAs($user)
            ->put(route('specialists.update', $specialist), $this->payload([
                'phone' => '',
                'mobile' => '',
            ]))
            ->assertSessionHasErrors('contact');

        $this->assertDatabaseHas('specialists', ['id' => $specialist->id]);
    }

    public function test_update_allows_swapping_phone_for_mobile(): void
    {
        $user = $this->userWith(['specialists.view', 'specialists.update']);
        $specialist = Specialist::factory()->create();

        $this->actingAs($user)
            ->put(route('specialists.update', $specialist), $this->payload([
                'phone' => '',
                'mobile' => '+5499999999999',
            ]))
            ->assertRedirect()
            ->assertSessionHas('success');

        $specialist->refresh();
        $this->assertNull($specialist->phone);
        $this->assertSame('+5499999999999', $specialist->mobile);
    }

    public function test_service_guards_contact_directly(): void
    {
        $this->expectException(\LogicException::class);

        app(SpecialistService::class)->create([
            'first_name' => 'Sin',
            'last_name' => 'Contacto',
            'phone' => null,
            'mobile' => null,
        ], null);
    }

    public function test_factory_always_provides_a_contact(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $specialist = Specialist::factory()->create();
            $this->assertTrue(trim((string) $specialist->phone) !== '' || trim((string) $specialist->mobile) !== '',
                'Specialist #'.$specialist->id.' se generó sin contacto.');
        }
    }
}
