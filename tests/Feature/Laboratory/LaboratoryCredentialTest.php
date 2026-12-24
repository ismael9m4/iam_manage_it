<?php

namespace Tests\Feature\Laboratory;

use App\Models\AuditLog;
use App\Models\Equipment;
use App\Models\LaboratoryCredential;

class LaboratoryCredentialTest extends LaboratoryTestCase
{
    private function credentialFor(Equipment $equipment, array $overrides = []): LaboratoryCredential
    {
        return LaboratoryCredential::factory()->create($overrides + ['equipment_id' => $equipment->id]);
    }

    public function test_index_requires_view_permission(): void
    {
        $user = $this->userWith([]);
        $this->actingAs($user)->get(route('laboratory.credentials.index'))->assertForbidden();
    }

    public function test_index_lists_credentials_without_exposing_secrets(): void
    {
        $user = $this->userWith(['laboratory.view']);
        $equipment = $this->equipment();
        $credential = $this->credentialFor($equipment, [
            'label' => 'Impresora_Admin',
            'secret_encrypted' => 'SuperSecreto123',
        ]);

        $this->actingAs($user)->get(route('laboratory.credentials.index'))
            ->assertOk()
            ->assertSee('Impresora_Admin')
            ->assertDontSee('SuperSecreto123');
    }

    public function test_show_does_not_reveal_plaintext(): void
    {
        $user = $this->userWith(['laboratory.view']);
        $credential = $this->credentialFor($this->equipment(), [
            'secret_encrypted' => 'SecretoNoVisible',
        ]);

        $this->actingAs($user)->get(route('laboratory.credentials.show', $credential))
            ->assertOk()
            ->assertDontSee('SecretoNoVisible');
    }

    public function test_store_creates_encrypted_credential(): void
    {
        $user = $this->userWith(['laboratory.create']);
        $equipment = $this->equipment();

        $this->actingAs($user)->post(route('laboratory.credentials.store'), [
            'equipment_id' => $equipment->id,
            'label' => 'Access Point',
            'username' => 'admin',
            'secret' => 'ClaveDeLab123!',
        ])->assertRedirect();

        $credential = LaboratoryCredential::latest('id')->first();
        $this->assertNotNull($credential);
        $this->assertEquals('ClaveDeLab123!', $credential->secret_encrypted);

        // En BD la cadena nunca se guarda en claro (cast encrypted).
        $raw = \DB::table('laboratory_credentials')->where('id', $credential->id)->value('secret_encrypted');
        $this->assertNotEquals('ClaveDeLab123!', $raw);
        $this->assertNotNull($raw);
    }

    public function test_create_requires_laboratory_create_permission(): void
    {
        $user = $this->userWith(['laboratory.view']);
        $this->actingAs($user)->get(route('laboratory.credentials.create'))->assertForbidden();
    }

    public function test_reveal_requires_specific_permission_and_audits(): void
    {
        $user = $this->userWith(['laboratory.view', 'laboratory.credentials.reveal']);
        $credential = $this->credentialFor($this->equipment());
        $this->actingAs($user)->get(route('laboratory.credentials.show', $credential))->assertOk();

        $this->actingAs($user)->post(route('laboratory.credentials.reveal', $credential))
            ->assertOk()
            ->assertSee($credential->secret_encrypted);

        $log = AuditLog::where('subject_type', LaboratoryCredential::class)
            ->where('subject_id', $credential->id)
            ->where('action', 'laboratory.credentials.reveal')
            ->first();
        $this->assertNotNull($log);
        $this->assertSame($user->id, $log->user_id);
        $this->assertSame('user', $log->actor_type);
    }

    public function test_reveal_without_specific_permission_is_forbidden(): void
    {
        $user = $this->userWith(['laboratory.view', 'laboratory.update']);
        $credential = $this->credentialFor($this->equipment());

        $this->actingAs($user)->post(route('laboratory.credentials.reveal', $credential))->assertForbidden();
    }

    public function test_edit_and_update_credential(): void
    {
        $user = $this->userWith(['laboratory.update']);
        $credential = $this->credentialFor($this->equipment());

        $this->actingAs($user)->get(route('laboratory.credentials.edit', $credential))->assertOk();

        $this->actingAs($user)->put(route('laboratory.credentials.update', $credential), [
            'label' => 'Nuevo rotulo',
        ])->assertRedirect();

        $this->assertEquals('Nuevo rotulo', $credential->fresh()->label);
    }

    public function test_delete_credential(): void
    {
        $user = $this->userWith(['laboratory.delete']);
        $credential = $this->credentialFor($this->equipment());

        $this->actingAs($user)->delete(route('laboratory.credentials.destroy', $credential))
            ->assertRedirect(route('laboratory.credentials.index'));

        $this->assertDatabaseMissing('laboratory_credentials', ['id' => $credential->id]);
    }
}
