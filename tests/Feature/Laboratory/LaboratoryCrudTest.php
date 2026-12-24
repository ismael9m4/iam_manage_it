<?php

namespace Tests\Feature\Laboratory;

use App\Enums\EquipmentStatus;
use App\Enums\LaboratoryEntryStatus;
use App\Models\LaboratoryEntry;
use App\Models\LaboratoryEntryEquipment;

class LaboratoryCrudTest extends LaboratoryTestCase
{
    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('laboratory.index'))->assertRedirect(route('login'));
    }

    public function test_user_without_permission_is_forbidden(): void
    {
        $user = $this->userWith([]);

        $this->actingAs($user)->get(route('laboratory.index'))->assertForbidden();
    }

    public function test_index_lists_entries_and_searches(): void
    {
        $user = $this->userWith(['laboratory.view']);
        $this->entry(['number' => 'LAB-0000001']);
        $this->entry(['number' => 'LAB-0000002', 'status' => LaboratoryEntryStatus::Cancelled->value]);

        $this->actingAs($user)->get(route('laboratory.index'))
            ->assertOk()
            ->assertSee('LAB-0000001')
            ->assertSee('LAB-0000002');

        $this->actingAs($user)->get(route('laboratory.index', ['q' => '0000001']))
            ->assertOk()
            ->assertSee('LAB-0000001')
            ->assertDontSee('LAB-0000002');
    }

    public function test_index_filters_by_status(): void
    {
        $user = $this->userWith(['laboratory.view']);
        $this->entry(['number' => 'LAB-0000001']);
        $this->entry(['number' => 'LAB-0000002', 'status' => LaboratoryEntryStatus::InProgress->value]);

        $this->actingAs($user)
            ->get(route('laboratory.index', ['status' => LaboratoryEntryStatus::Open->value]))
            ->assertOk()
            ->assertSee('LAB-0000001')
            ->assertDontSee('LAB-0000002');
    }

    public function test_create_requires_permission(): void
    {
        $user = $this->userWith(['laboratory.view']);

        $this->actingAs($user)->get(route('laboratory.create'))->assertForbidden();
    }

    public function test_store_creates_entry_with_lab_number_equipment_and_items(): void
    {
        $user = $this->userWith(['laboratory.create']);
        $client = $this->client();
        $equipment = $this->equipment($client);

        $entry = $this->createEntryViaHttp($user, [
            'client_id' => $client->id,
            'equipment' => [
                [
                    'equipment_id' => $equipment->id,
                    'condition_in' => 'Funciona, rayas menores',
                    'items' => [
                        ['name' => 'Cable de alimentación', 'quantity' => 1],
                        ['name' => 'Manual del usuario', 'quantity' => 1],
                    ],
                ],
            ],
            'problem_report' => 'No imprime en color',
        ]);

        $this->assertNotNull($entry->number);
        $this->assertStringStartsWith('LAB-', $entry->number);
        $this->assertEquals(LaboratoryEntryStatus::Open->value, $entry->status->value);
        $this->assertCount(1, $entry->entryEquipment);
        $this->assertCount(2, $entry->items);
        $this->assertEquals('Funciona, rayas menores', $entry->entryEquipment()->first()->condition_in);
        $this->assertEquals($client->id, $entry->client_id);

        // Utiliza la secuencia de documentos (D017) sin repetir.
        $second = $this->createEntryViaHttp($user, [
            'client_id' => $client->id,
            'equipment' => [
                ['equipment_id' => $this->equipment($client)->id, 'condition_in' => 'Ok'],
            ],
        ]);
        $this->assertNotEquals($entry->number, $second->number);
    }

    public function test_store_sets_equipment_in_laboratory_with_history_source(): void
    {
        $user = $this->userWith(['laboratory.create', 'laboratory.update']);
        $client = $this->client();
        $equipment = $this->equipment($client);

        $this->actingAs($user)->post(route('laboratory.store'), [
            'client_id' => $client->id,
            'equipment' => [
                ['equipment_id' => $equipment->id, 'condition_in' => 'Bien'],
            ],
        ]);

        $this->assertSame(EquipmentStatus::InLaboratory, $equipment->fresh()->status);

        $entry = LaboratoryEntryEquipment::latest('id')->first()->entry;
        $history = $equipment->history()->where('event_type', 'laboratory.entry_opened')->first();
        $this->assertNotNull($history);
        $this->assertEquals(LaboratoryEntry::class, $history->source_type);
        $this->assertSame((string) $entry->id, $history->source_id);
    }

    public function test_store_rejects_equipment_not_owned_by_client(): void
    {
        $user = $this->userWith(['laboratory.create']);
        $client = $this->client();
        $otherOwner = $this->client();
        $equipment = $this->equipment($otherOwner);

        $this->actingAs($user)->post(route('laboratory.store'), [
            'client_id' => $client->id,
            'equipment' => [
                ['equipment_id' => $equipment->id, 'condition_in' => 'Ok'],
            ],
        ])->assertSessionHas('error');
    }

    public function test_store_rejects_terminal_equipment(): void
    {
        $user = $this->userWith(['laboratory.create']);
        $client = $this->client();
        $equipment = $this->equipment($client, EquipmentStatus::Retired->value);

        $this->actingAs($user)->post(route('laboratory.store'), [
            'client_id' => $client->id,
            'equipment' => [
                ['equipment_id' => $equipment->id, 'condition_in' => 'Ok'],
            ],
        ])->assertSessionHas('error');
    }

    public function test_store_requires_client_and_equipment(): void
    {
        $user = $this->userWith(['laboratory.create']);

        $this->actingAs($user)->post(route('laboratory.store'), [])
            ->assertSessionHasErrors('client_id');

        $client = $this->client();
        $this->actingAs($user)->post(route('laboratory.store'), ['client_id' => $client->id])
            ->assertSessionHasErrors('equipment');
    }

    public function test_show_displays_entry(): void
    {
        $user = $this->userWith(['laboratory.view']);
        $entry = $this->entry(['number' => 'LAB-0000001']);

        $this->actingAs($user)->get(route('laboratory.show', $entry))
            ->assertOk()
            ->assertSee('LAB-0000001');
    }

    public function test_edit_and_update_modify_entry(): void
    {
        $user = $this->userWith(['laboratory.update']);
        $client = $this->client();
        $equipment = $this->equipment($client);
        $entry = $this->entry(['client_id' => $client->id, 'problem_report' => 'Original']);

        LaboratoryEntryEquipment::create([
            'laboratory_entry_id' => $entry->id,
            'equipment_id' => $equipment->id,
            'condition_in' => 'Bien',
        ]);

        $this->actingAs($user)->get(route('laboratory.edit', $entry))->assertOk();

        $this->actingAs($user)->put(route('laboratory.update', $entry), [
            'problem_report' => 'Actualizado',
            'equipment' => [
                ['equipment_id' => $equipment->id, 'condition_in' => 'Se actualizó la condición'],
            ],
        ])->assertRedirect(route('laboratory.show', $entry));

        $this->assertEquals('Actualizado', $entry->fresh()->problem_report);
        $this->assertEquals('Se actualizó la condición', $entry->fresh()->entryEquipment()->first()->condition_in);
    }

    public function test_terminal_entry_cannot_be_updated(): void
    {
        $user = $this->userWith(['laboratory.update']);
        $entry = $this->entry(['status' => LaboratoryEntryStatus::Closed->value]);

        $this->actingAs($user)->put(route('laboratory.update', $entry), ['problem_report' => 'X'])
            ->assertSessionHas('error');
    }
}
