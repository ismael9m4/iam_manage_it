<?php

namespace Tests\Feature\Laboratory;

use App\Enums\LaboratoryEntryStatus;
use App\Models\LaboratoryCredential;
use App\Models\LaboratoryEntryEquipment;
use App\Models\LaboratoryEntryItem;
use App\Models\User;

class LaboratoryViewsRenderTest extends LaboratoryTestCase
{
    private function verboseUser(): User
    {
        return $this->userWith([
            'laboratory.view',
            'laboratory.create',
            'laboratory.update',
            'laboratory.delete',
            'laboratory.close_egress',
            'laboratory.cancel',
            'laboratory.credentials.reveal',
        ]);
    }

    public function test_index_renders(): void
    {
        $user = $this->userWith(['laboratory.view']);
        $this->entry(['number' => 'LAB-0000001']);

        $this->actingAs($user)->get(route('laboratory.index'))->assertOk()->assertSee('LAB-0000001');
    }

    public function test_create_renders(): void
    {
        $user = $this->userWith(['laboratory.create']);
        $client = $this->client();
        $equipment = $this->equipment($client);

        $this->actingAs($user)->get(route('laboratory.create'))
            ->assertOk()
            ->assertSee($equipment->internal_code);
    }

    public function test_show_renders_with_equipment_and_history(): void
    {
        $user = $this->verboseUser();
        $client = $this->client();
        $equipment = $this->equipment($client);
        $entry = $this->entry(['client_id' => $client->id, 'status' => LaboratoryEntryStatus::InProgress->value, 'receipt_printed_at' => now()]);
        $row = LaboratoryEntryEquipment::create([
            'laboratory_entry_id' => $entry->id,
            'equipment_id' => $equipment->id,
            'condition_in' => 'Ok',
        ]);
        LaboratoryEntryItem::create([
            'laboratory_entry_id' => $entry->id,
            'laboratory_entry_equipment_id' => $row->id,
            'name' => 'Cable de alimentación',
            'quantity' => 1,
        ]);

        $this->actingAs($user)->get(route('laboratory.show', $entry))
            ->assertOk()
            ->assertSee($entry->number)
            ->assertSee($equipment->internal_code)
            ->assertSee('Cable de alimentación');
    }

    public function test_edit_renders(): void
    {
        $user = $this->userWith(['laboratory.update']);
        $client = $this->client();
        $equipment = $this->equipment($client);
        $entry = $this->entry(['client_id' => $client->id]);
        LaboratoryEntryEquipment::create([
            'laboratory_entry_id' => $entry->id,
            'equipment_id' => $equipment->id,
            'condition_in' => 'Ok',
        ]);

        $this->actingAs($user)->get(route('laboratory.edit', $entry))
            ->assertOk()
            ->assertSee($entry->number);
    }

    public function test_credentials_views_render_without_secrets(): void
    {
        $user = $this->verboseUser();
        $credential = LaboratoryCredential::factory()->create([
            'equipment_id' => $this->equipment()->id,
            'label' => 'Rotulo visible',
            'secret_encrypted' => 'Secreto123Invisible',
        ]);

        $this->actingAs($user)->get(route('laboratory.credentials.index'))
            ->assertOk()->assertSee('Rotulo visible')->assertDontSee('Secreto123Invisible');

        $this->actingAs($user)->get(route('laboratory.credentials.create'))->assertOk();

        $this->actingAs($user)->get(route('laboratory.credentials.show', $credential))
            ->assertOk()->assertDontSee('Secreto123Invisible');

        $this->actingAs($user)->get(route('laboratory.credentials.edit', $credential))->assertOk();

        $this->actingAs($user)->post(route('laboratory.credentials.reveal', $credential))
            ->assertOk()->assertSee('Secreto123Invisible');
    }
}
