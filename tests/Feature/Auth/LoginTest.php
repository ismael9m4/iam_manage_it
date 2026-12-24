<?php

namespace Tests\Feature\Auth;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(array $overrides = []): User
    {
        $org = Organization::firstOrCreate(
            ['tax_id' => '20-99999999-9'],
            ['name' => 'Test Org', 'active' => true]
        );

        return User::create(array_merge([
            'organization_id' => $org->id,
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
            'active' => true,
        ], $overrides));
    }

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('Iniciar Sesión');
    }

    public function test_users_can_authenticate_using_valid_credentials(): void
    {
        $user = $this->createUser();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('dashboard'));
    }

    public function test_users_can_not_authenticate_using_invalid_credentials(): void
    {
        $user = $this->createUser();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    public function test_users_can_logout(): void
    {
        $user = $this->createUser();

        $this->actingAs($user);
        $response = $this->post('/logout');
        $this->assertGuest();
    }

    public function test_unauthenticated_user_cannot_access_panel(): void
    {
        $response = $this->get('/dashboard');
        $response->assertRedirect('/login');
    }
}
