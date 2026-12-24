<?php

namespace Tests\Feature\F9A;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

/**
 * Fase 9-A Users (D037/D038): CRUD, RBAC, guards de super_admin, auditoría
 * y protección de credenciales. El panel vive en Administration (permitir roles
 * con administration.* y el módulo administration habilitado).
 */
class UserAdminTest extends F9ATestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->enableModules(['administration']);
    }

    // ---------- RBAC ----------

    public function test_index_requires_users_view_permission(): void
    {
        $this->actingAs($this->userWith(['dashboard.view']));

        $this->get(route('administration.users.index'))->assertForbidden();
    }

    public function test_index_lists_users(): void
    {
        $created = $this->userWith(['administration.users.view']);

        $this->actingAs($created)->get(route('administration.users.index'))
            ->assertOk()
            ->assertSee($created->name)
            ->assertSee($created->email);
    }

    public function test_create_form_requires_permission(): void
    {
        $this->actingAs($this->userWith(['administration.users.view']));

        $this->get(route('administration.users.create'))->assertForbidden();
    }

    public function test_store_requires_create_permission(): void
    {
        $this->actingAs($this->userWith(['administration.users.view']));

        $this->post(route('administration.users.store'), $this->userPayload())
            ->assertForbidden();
    }

    public function test_edit_requires_update_permission(): void
    {
        $this->actingAs($this->userWith(['administration.users.view']));

        $target = $this->userWith(['administration.users.view']);

        $this->get(route('administration.users.edit', $target))->assertForbidden();
        $this->put(route('administration.users.update', $target), $this->userPayload())
            ->assertForbidden();
    }

    // ---------- Create / Update ----------

    public function test_store_creates_user_with_hashed_password_and_audits(): void
    {
        $this->actingAs($this->userWith(['administration.users.create', 'administration.users.view']));

        $plain = 'secret-pass-123';

        $this->post(route('administration.users.store'), $this->userPayload(['password' => $plain, 'password_confirmation' => $plain]))
            ->assertRedirect();

        $user = User::where('email', 'nuevo@example.com')->first();
        $this->assertNotNull($user);
        $this->assertNotSame($plain, $user->password);
        $this->assertTrue(Hash::check($plain, $user->password));

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'administration.users.create',
            'module' => 'administration',
            'subject_type' => User::class,
            'subject_id' => $user->id,
        ]);
    }

    public function test_store_rejects_duplicate_email(): void
    {
        $existing = $this->userWith(['administration.users.create']);

        $this->actingAs($existing);

        $this->post(route('administration.users.store'), $this->userPayload(['email' => $existing->email]))
            ->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('users', ['email' => $existing->email, 'name' => 'Nuevo Usuario']);
    }

    public function test_store_rejects_short_password(): void
    {
        $this->actingAs($this->userWith(['administration.users.create']));

        $this->post(route('administration.users.store'), $this->userPayload(['password' => 'short', 'password_confirmation' => 'short']))
            ->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'nuevo@example.com']);
    }

    public function test_store_ignores_roles_without_assign_permission(): void
    {
        $this->actingAs($this->userWith(['administration.users.create']));

        $this->post(route('administration.users.store'), $this->userPayload(['roles' => [$this->role('technician')->id]]))
            ->assertRedirect();

        $user = User::where('email', 'nuevo@example.com')->first();
        $this->assertTrue($user->roles()->get()->isEmpty());
    }

    public function test_store_assigns_roles_with_assign_permission(): void
    {
        $this->actingAs($this->userWith(['administration.users.create', 'administration.roles.assign']));

        $this->post(route('administration.users.store'), $this->userPayload(['roles' => [$this->role('technician')->id]]))
            ->assertRedirect();

        $user = User::where('email', 'nuevo@example.com')->first();
        $this->assertTrue($user->hasRole('technician'));
    }

    public function test_update_edits_fields_and_roles(): void
    {
        $actor = $this->userWith(['administration.users.create', 'administration.users.update', 'administration.roles.assign']);

        $target = $this->userWith(['administration.users.view']);

        $this->actingAs($actor);

        $this->put(route('administration.users.update', $target), [
            'name' => 'Nombre Editado',
            'email' => $target->email,
            'phone' => '5555-0000',
            'organization_id' => $target->organization_id,
            'active' => '1',
            'roles' => [$this->role('technician')->id],
        ])->assertRedirect(route('administration.users.show', $target));

        $target->refresh();
        $this->assertSame('Nombre Editado', $target->name);
        $this->assertSame('5555-0000', $target->phone);
        $this->assertTrue($target->hasRole('technician'));
    }

    public function test_update_changes_password_when_provided(): void
    {
        $actor = $this->userWith(['administration.users.update']);
        $target = $this->userWith(['administration.users.view']);

        $this->actingAs($actor);

        $this->put(route('administration.users.update', $target), [
            'name' => $target->name,
            'email' => $target->email,
            'organization_id' => $target->organization_id,
            'active' => '1',
            'password' => 'new-pass-456',
            'password_confirmation' => 'new-pass-456',
        ])->assertRedirect();

        $this->assertTrue(Hash::check('new-pass-456', $target->refresh()->password));
    }

    public function test_update_keeps_password_when_blank(): void
    {
        $actor = $this->userWith(['administration.users.update']);
        $target = $this->userWith(['administration.users.view']);

        $this->actingAs($actor);

        $before = $target->password;

        $this->put(route('administration.users.update', $target), [
            'name' => $target->name,
            'email' => $target->email,
            'organization_id' => $target->organization_id,
            'active' => '1',
        ])->assertRedirect();

        $this->assertSame($before, $target->refresh()->password);
    }

    // ---------- Credenciales nunca expuestas ----------

    public function test_show_page_does_not_leak_credentials(): void
    {
        $plain = 'credencial-secreta';
        $target = $this->userWith(['administration.users.view']);

        $response = $this->actingAs($this->userWith(['administration.users.view']))
            ->get(route('administration.users.show', $target));

        $response->assertOk();
        $this->assertStringNotContainsString($plain, $response->getContent());
        $this->assertStringNotContainsString($target->password, $response->getContent());
    }

    // ---------- Guardas de super_admin / lockout (D038) ----------

    public function test_non_super_admin_cannot_grant_super_admin_role(): void
    {
        $this->actingAs($this->userWith(['administration.users.create', 'administration.roles.assign']));

        $this->post(route('administration.users.store'), $this->userPayload(['roles' => [$this->role('super_admin')->id]]))
            ->assertRedirect()
            ->assertSessionHas('error');

        // El alta se rechazó por la guarda de escalada: el usuario NO se creó.
        $this->assertDatabaseMissing('users', ['email' => 'nuevo@example.com']);
    }

    public function test_super_admin_can_grant_super_admin_role(): void
    {
        $this->actingAs($this->superAdmin());

        $this->post(route('administration.users.store'), $this->userPayload(['roles' => [$this->role('super_admin')->id]]))
            ->assertRedirect();

        $user = User::where('email', 'nuevo@example.com')->first();
        $this->assertTrue($user->hasRole('super_admin'));
    }

    public function test_non_super_admin_cannot_remove_super_admin_role(): void
    {
        $target = $this->superAdmin('target@example.com');

        $actor = $this->userWith(['administration.users.update', 'administration.roles.assign']);

        $this->actingAs($actor)
            ->put(route('administration.users.update', $target), [
                'name' => $target->name,
                'email' => $target->email,
                'organization_id' => $target->organization_id,
                'active' => '1',
                'roles' => [],
            ])
            ->assertSessionHas('error');

        $this->assertTrue($target->fresh()->hasRole('super_admin'));
    }

    public function test_cannot_deactivate_own_user(): void
    {
        $actor = $this->userWith(['administration.users.update']);

        $this->actingAs($actor)
            ->patch(route('administration.users.toggle-active', $actor))
            ->assertSessionHas('error');

        $this->assertTrue($actor->fresh()->active);
    }

    public function test_cannot_deactivate_last_active_super_admin(): void
    {
        $only = $this->superAdmin('only@example.com');
        $actor = $this->userWith(['administration.users.update']);

        $this->actingAs($actor)
            ->patch(route('administration.users.toggle-active', $only))
            ->assertSessionHas('error');

        $this->assertTrue($only->fresh()->active);
    }

    public function test_super_admin_can_deactivate_another_when_another_active_exists(): void
    {
        $actor = $this->superAdmin('actor@example.com');
        $target = $this->superAdmin('target@example.com');

        $this->actingAs($actor)
            ->patch(route('administration.users.toggle-active', $target))
            ->assertRedirect();

        $this->assertFalse($target->fresh()->active);
    }

    public function test_admin_cannot_deactivate_super_admin_when_only_one(): void
    {
        $only = $this->superAdmin('only@example.com');
        $actor = $this->userWith(['administration.users.update']);

        $this->actingAs($actor)
            ->put(route('administration.users.update', $only), [
                'name' => $only->name,
                'email' => $only->email,
                'organization_id' => $only->organization_id,
                'active' => '0',
                'roles' => [$this->role('super_admin')->id],
            ])
            ->assertSessionHas('error');

        $this->assertTrue($only->fresh()->active);
    }

    // ---------- Toggle (activación/desactivación) ----------

    public function test_toggle_reactivates_inactive_user(): void
    {
        $actor = $this->userWith(['administration.users.update']);

        $target = User::create([
            'organization_id' => $this->org()->id,
            'name' => 'Inactivo',
            'email' => 'inactivo@example.com',
            'password' => 'password',
            'active' => false,
        ]);

        $this->actingAs($actor)
            ->patch(route('administration.users.toggle-active', $target))
            ->assertRedirect(route('administration.users.show', $target));

        $this->assertTrue($target->fresh()->active);
    }

    // ---------- Reset de contraseña (mecanismo seguro existente) ----------

    public function test_send_password_reset_uses_broker_and_audits(): void
    {
        Notification::fake();

        $target = $this->userWith(['administration.users.view']);
        $actor = $this->userWith(['administration.users.update']);

        $this->actingAs($actor)
            ->post(route('administration.users.send-password-reset', $target))
            ->assertRedirect()
            ->assertSessionHas('success');

        Notification::assertSentTo($target, ResetPassword::class);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'administration.users.password_reset',
            'module' => 'administration',
            'subject_type' => User::class,
            'subject_id' => $target->id,
        ]);
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::create([
            'organization_id' => $this->org()->id,
            'name' => 'Desactivado',
            'email' => 'desactivado@example.com',
            'password' => 'password',
            'active' => false,
        ]);

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    private function userPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Nuevo Usuario',
            'email' => 'nuevo@example.com',
            'password' => 'secret-pass-123',
            'password_confirmation' => 'secret-pass-123',
            'organization_id' => $this->org()->id,
            'active' => '1',
        ], $overrides);
    }
}
