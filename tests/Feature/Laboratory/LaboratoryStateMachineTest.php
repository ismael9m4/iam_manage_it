<?php

namespace Tests\Feature\Laboratory;

use App\Enums\EquipmentStatus;
use App\Enums\LaboratoryEntryStatus;
use App\Models\LaboratoryEntryEquipment;
use App\Models\LaboratoryEntryItem;
use App\Models\LaboratoryEntryStatusHistory;
use App\Models\User;
use App\Services\LaboratoryEntryService;

class LaboratoryStateMachineTest extends LaboratoryTestCase
{
    private function allowedUser(): User
    {
        return $this->userWith([
            'laboratory.create',
            'laboratory.update',
            'laboratory.close_egress',
            'laboratory.cancel',
        ]);
    }

    private function attachEquipment(LaboratoryEntryEquipment $row, array $items = []): void
    {
        foreach ($items as $name) {
            LaboratoryEntryItem::create([
                'laboratory_entry_id' => $row->laboratory_entry_id,
                'laboratory_entry_equipment_id' => $row->id,
                'name' => $name,
                'quantity' => 1,
            ]);
        }
    }

    public function test_open_can_go_to_in_progress(): void
    {
        $user = $this->allowedUser();
        $entry = $this->entry();

        $this->actingAs($user)
            ->patch(route('laboratory.status', $entry), ['status' => LaboratoryEntryStatus::InProgress->value])
            ->assertRedirect(route('laboratory.show', $entry));

        $this->assertEquals(LaboratoryEntryStatus::InProgress->value, $entry->fresh()->status->value);
    }

    public function test_in_progress_can_go_to_ready_for_pickup(): void
    {
        $user = $this->allowedUser();
        $entry = $this->entry(['status' => LaboratoryEntryStatus::InProgress->value]);

        $this->actingAs($user)
            ->patch(route('laboratory.status', $entry), ['status' => LaboratoryEntryStatus::ReadyForPickup->value])
            ->assertRedirect(route('laboratory.show', $entry));

        $this->assertEquals(LaboratoryEntryStatus::ReadyForPickup->value, $entry->fresh()->status->value);
    }

    public function test_open_cannot_skip_directly_to_closed(): void
    {
        $user = $this->allowedUser();
        $entry = $this->entry();

        $this->actingAs($user)
            ->post(route('laboratory.egress', $entry), [
                'exit_technician' => $this->specialist()->id,
                'diagnosis' => 'Sin servicio',
            ])
            ->assertForbidden();

        $this->assertEquals(LaboratoryEntryStatus::Open->value, $entry->fresh()->status->value);
    }

    public function test_egress_requires_condition_out_for_all_equipment(): void
    {
        $user = $this->allowedUser();
        $client = $this->client();
        $entry = $this->entry(['status' => LaboratoryEntryStatus::InProgress->value, 'client_id' => $client->id]);
        $row = LaboratoryEntryEquipment::create([
            'laboratory_entry_id' => $entry->id,
            'equipment_id' => $this->equipment($client)->id,
            'condition_in' => 'Sin observaciones',
        ]);

        $this->actingAs($user)
            ->post(route('laboratory.egress', $entry), ['exit_technician' => $this->specialist()->id])
            ->assertSessionHas('error');

        $this->assertEquals(LaboratoryEntryStatus::InProgress->value, $entry->fresh()->status->value);
        $this->assertNull($entry->fresh()->exit_datetime);
    }

    public function test_egress_requires_returned_accessories(): void
    {
        $user = $this->allowedUser();
        $client = $this->client();
        $equipment = $this->equipment($client);
        $entry = $this->entry(['status' => LaboratoryEntryStatus::InProgress->value, 'client_id' => $client->id]);
        $row = LaboratoryEntryEquipment::create([
            'laboratory_entry_id' => $entry->id,
            'equipment_id' => $equipment->id,
            'condition_in' => 'Sin observaciones',
        ]);
        $this->attachEquipment($row, ['Cable de alimentación']);

        $this->actingAs($user)->post(route('laboratory.egress', $entry), [
            'exit_technician' => $this->specialist()->id,
            'equipment_conditions' => [$equipment->id => 'Operativo'],
        ])->assertSessionHas('error');

        $this->assertEquals(LaboratoryEntryStatus::InProgress->value, $entry->fresh()->status->value);
    }

    public function test_egress_closes_entry_and_restores_equipment_to_active(): void
    {
        $user = $this->allowedUser();
        $client = $this->client();
        $equipment = $this->equipment($client, EquipmentStatus::InLaboratory->value);
        $entry = $this->entry(['status' => LaboratoryEntryStatus::InProgress->value, 'client_id' => $client->id]);
        $row = LaboratoryEntryEquipment::create([
            'laboratory_entry_id' => $entry->id,
            'equipment_id' => $equipment->id,
            'condition_in' => 'Sin observaciones',
        ]);
        $this->attachEquipment($row, ['Cable de alimentación']);
        $item = $entry->items()->first();

        $this->actingAs($user)->post(route('laboratory.egress', $entry), [
            'exit_technician' => $this->specialist()->id,
            'diagnosis' => 'Se reemplazó el cartucho',
            'work_performed' => 'Cambio de cartucho cian',
            'final_condition' => 'Operativo',
            'equipment_conditions' => [$equipment->id => 'Operativo, funcionando'],
            'returned_items' => [$item->id],
        ])->assertRedirect(route('laboratory.show', $entry));

        $entry->refresh();
        $this->assertEquals(LaboratoryEntryStatus::Closed->value, $entry->status->value);
        $this->assertNotNull($entry->exit_datetime);
        $this->assertEquals('Se reemplazó el cartucho', $entry->diagnosis);
        $this->assertEquals(EquipmentStatus::Active->value, $equipment->fresh()->status->value);
        $this->assertNotNull($row->fresh()->condition_out);
        $this->assertNotNull($item->fresh()->returned_at);

        // equipment_history con origen = el ingreso (D018).
        $history = $equipment->history()->where('event_type', 'laboratory.entry_closed')->first();
        $this->assertNotNull($history);
        $this->assertSame((string) $entry->id, $history->source_id);
    }

    public function test_ready_for_pickup_can_be_closed(): void
    {
        $user = $this->allowedUser();
        $client = $this->client();
        $equipment = $this->equipment($client, EquipmentStatus::InLaboratory->value);
        $entry = $this->entry(['status' => LaboratoryEntryStatus::ReadyForPickup->value, 'client_id' => $client->id]);
        LaboratoryEntryEquipment::create([
            'laboratory_entry_id' => $entry->id,
            'equipment_id' => $equipment->id,
            'condition_in' => 'Ok',
        ]);

        $this->actingAs($user)->post(route('laboratory.egress', $entry), [
            'exit_technician' => $this->specialist()->id,
            'equipment_conditions' => [$equipment->id => 'Entregado'],
        ])->assertRedirect(route('laboratory.show', $entry));

        $this->assertEquals(LaboratoryEntryStatus::Closed->value, $entry->fresh()->status->value);
    }

    public function test_entry_can_be_cancelled_from_open_in_progress_and_ready(): void
    {
        $user = $this->allowedUser();

        foreach ([LaboratoryEntryStatus::Open, LaboratoryEntryStatus::InProgress, LaboratoryEntryStatus::ReadyForPickup] as $from) {
            $entry = $this->entry(['status' => $from->value]);
            $this->actingAs($user)
                ->patch(route('laboratory.cancel', $entry), ['reason' => 'Cliente desiste'])
                ->assertRedirect(route('laboratory.show', $entry));
            $this->assertEquals(LaboratoryEntryStatus::Cancelled->value, $entry->fresh()->status->value);
        }
    }

    public function test_cancel_requires_reason(): void
    {
        $user = $this->allowedUser();
        $entry = $this->entry();

        $this->actingAs($user)->patch(route('laboratory.cancel', $entry), [])
            ->assertSessionHasErrors('reason');
    }

    public function test_terminal_states_are_final(): void
    {
        $user = $this->allowedUser();

        $closed = $this->entry(['status' => LaboratoryEntryStatus::Closed->value]);
        $this->actingAs($user)
            ->patch(route('laboratory.status', $closed), ['status' => LaboratoryEntryStatus::InProgress->value])
            ->assertSessionHas('error');
        $this->assertEquals(LaboratoryEntryStatus::Closed->value, $closed->fresh()->status->value);

        $cancelled = $this->entry(['status' => LaboratoryEntryStatus::Cancelled->value]);
        $this->actingAs($user)
            ->patch(route('laboratory.cancel', $cancelled), ['reason' => 'X'])
            ->assertForbidden();
    }

    public function test_status_change_records_append_only_history(): void
    {
        $user = $this->allowedUser();
        $entry = $this->entry();

        $this->actingAs($user)->patch(route('laboratory.status', $entry), ['status' => LaboratoryEntryStatus::InProgress->value]);

        $event = LaboratoryEntryStatusHistory::where('entry_id', $entry->id)
            ->where('from_status', LaboratoryEntryStatus::Open->value)
            ->where('to_status', LaboratoryEntryStatus::InProgress->value)
            ->first();
        $this->assertNotNull($event);
        $this->assertSame($user->id, $event->user_id);
    }

    public function test_status_history_is_append_only(): void
    {
        $this->expectException(\LogicException::class);

        $history = LaboratoryEntryStatusHistory::create([
            'entry_id' => $this->entry()->id,
            'from_status' => 'open',
            'to_status' => 'in_progress',
        ]);
        $history->update(['reason' => 'tampered']);
    }

    public function test_egress_requires_close_egress_permission(): void
    {
        $user = $this->userWith(['laboratory.view', 'laboratory.update']);
        $client = $this->client();
        $equipment = $this->equipment($client);
        $entry = $this->entry(['status' => LaboratoryEntryStatus::InProgress->value, 'client_id' => $client->id]);
        LaboratoryEntryEquipment::create([
            'laboratory_entry_id' => $entry->id,
            'equipment_id' => $equipment->id,
            'condition_in' => 'Ok',
        ]);

        $this->actingAs($user)->post(route('laboratory.egress', $entry), [
            'exit_technician' => $this->specialist()->id,
            'equipment_conditions' => [$equipment->id => 'Ok'],
        ])->assertForbidden();
    }

    public function test_cancel_requires_cancel_permission(): void
    {
        $user = $this->userWith(['laboratory.view', 'laboratory.update']);
        $entry = $this->entry();

        $this->actingAs($user)->patch(route('laboratory.cancel', $entry), ['reason' => 'X'])
            ->assertForbidden();
    }

    public function test_service_layer_rejects_invalid_transition(): void
    {
        $this->expectException(\LogicException::class);

        $entry = $this->entry(['status' => LaboratoryEntryStatus::Open->value]);
        app(LaboratoryEntryService::class)->changeStatus($entry, LaboratoryEntryStatus::ReadyForPickup, [], null);
    }
}
