<?php

namespace Tests\Feature\QrLabels;

use App\Models\Attachment;
use App\Models\Equipment;
use App\Models\EquipmentType;
use App\Models\Module;
use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\AttachmentService;
use App\Services\EquipmentQrService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Adjuntos (D026): whitelist de entidades, MIME real, tamaño, nombre server-side,
 * descarga autorizada y huella de auditoría. Disco local privado p<=.
 */
class AttachmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        Module::firstOrCreate(['key' => 'equipment'], ['name' => 'Equipment', 'enabled' => true, 'sort_order' => 1]);
        Module::firstOrCreate(['key' => 'qr_labels'], ['name' => 'QR', 'enabled' => true, 'sort_order' => 2]);
        Module::firstOrCreate(['key' => 'guarantees'], ['name' => 'Garantías', 'enabled' => true, 'sort_order' => 3]);
    }

    protected function equipment(): Equipment
    {
        $type = EquipmentType::factory()->create();
        $equipment = Equipment::factory()->create(['equipment_type_id' => $type->id]);
        app(EquipmentQrService::class)->ensure($equipment);

        return $equipment;
    }

    protected function user(?array $permissions = null): User
    {
        $permissions ??= ['equipment.view', 'equipment.update'];
        $org = Organization::firstOrCreate(['tax_id' => '20-12345678-9'], ['name' => 'Test Org', 'active' => true]);

        $role = Role::firstOrCreate(['name' => 'op'.uniqid()]);
        foreach ($permissions as $name) {
            $role->permissions()->syncWithoutDetaching(Permission::firstOrCreate(['name' => $name])->id);
        }

        $user = User::create([
            'organization_id' => $org->id,
            'name' => 'T',
            'email' => 'a'.uniqid().'@example.com',
            'password' => 'password',
            'active' => true,
        ]);
        $user->roles()->attach($role);

        return $user;
    }

    public function test_store_png_attachment_succeeds(): void
    {
        $user = $this->user();
        $equipment = $this->equipment();

        $this->actingAs($user)
            ->post(route('attachments.store'), [
                'attachable_type' => 'equipment',
                'attachable_id' => $equipment->id,
                'file' => UploadedFile::fake()->image('foto.png'),
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('attachments', [
            'attachable_type' => Equipment::class,
            'attachable_id' => $equipment->id,
            'mime' => 'image/png',
        ]);

        Storage::disk('local')->assertExists(
            Attachment::first()->path
        );
    }

    public function test_store_rejects_disallowed_extension(): void
    {
        $user = $this->user();
        $equipment = $this->equipment();

        $this->actingAs($user)
            ->post(route('attachments.store'), [
                'attachable_type' => 'equipment',
                'attachable_id' => $equipment->id,
                'file' => UploadedFile::fake()->create('malware.exe', 100, 'application/octet-stream'),
            ])
            ->assertSessionHasErrors('file');
    }

    public function test_store_rejects_entity_outside_whitelist(): void
    {
        $user = $this->user();
        $type = EquipmentType::factory()->create();

        $this->actingAs($user)
            ->post(route('attachments.store'), [
                'attachable_type' => 'equipment_type',
                'attachable_id' => $type->id,
                'file' => UploadedFile::fake()->image('x.png'),
            ])
            ->assertSessionHasErrors('attachable_type');
    }

    public function test_download_authorized_only_for_module_view_perm(): void
    {
        $equipment = $this->equipment();
        $user = $this->user(['equipment.view']);

        $this->actingAs($user);
        $attachment = app(AttachmentService::class)->store(
            'equipment',
            $equipment->id,
            UploadedFile::fake()->image('foto.png'),
            $user,
        );

        $this->actingAs($user)
            ->get(route('attachments.download', $attachment))
            ->assertOk();
    }

    public function test_store_includes_uploader_and_audit(): void
    {
        $user = $this->user();
        $equipment = $this->equipment();

        $this->actingAs($user)
            ->post(route('attachments.store'), [
                'attachable_type' => 'equipment',
                'attachable_id' => $equipment->id,
                'file' => UploadedFile::fake()->image('foto.png'),
            ]);

        $this->assertDatabaseHas('attachments', ['uploaded_by' => $user->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'attachments.created']);
    }
}
