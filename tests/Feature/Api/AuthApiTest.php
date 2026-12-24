<?php

namespace Tests\Feature\Api;

/**
 * Autenticación de la API v1 (#38, D029): login emite token Sanctum, logout lo revoca,
 * me exige token, errores JSON y rate limit de login (5/min por IP).
 */
class AuthApiTest extends ApiTestCase
{
    private function userCredentials(): array
    {
        $user = $this->userWith([]);

        return ['email' => $user->email, 'password' => 'password'];
    }

    public function test_login_returns_token(): void
    {
        $credentials = $this->userCredentials();

        $this->postJson('/api/v1/login', $credentials)
            ->assertOk()
            ->assertJsonStructure(['data' => ['token', 'token_type', 'user' => ['email']]])
            ->assertJsonPath('data.token_type', 'Bearer');
    }

    public function test_login_invalid_credentials_returns_401_json(): void
    {
        $this->postJson('/api/v1/login', ['email' => 'nobody@api.example.com', 'password' => 'wrong'])
            ->assertStatus(401)
            ->assertJson(['message' => 'Credenciales inválidas.']);
    }

    public function test_login_validation_returns_422_json(): void
    {
        $this->postJson('/api/v1/login', ['email' => 'no-an-email'])
            ->assertStatus(422)
            ->assertJsonStructure(['message', 'errors']);
    }

    public function test_me_requires_token(): void
    {
        $this->getJson('/api/v1/me')->assertStatus(401);
    }

    public function test_me_returns_profile(): void
    {
        $user = $this->userWith(['notifications.view']);
        $this->actingAsApiUser($user)
            ->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.email', $user->email);
    }

    public function test_logout_revokes_token(): void
    {
        $credentials = $this->userCredentials();

        $login = $this->postJson('/api/v1/login', $credentials)->assertOk();
        $token = $login->json('data.token');

        $this->withToken($token)
            ->postJson('/api/v1/logout')
            ->assertOk()
            ->assertJson(['message' => 'Sesión cerrada correctamente.']);

        // La app de test se reutiliza entre requests (RequestGuard cachea al usuario):
        // para verificar la revocación la próxima petición debe re-resolver el token.
        app('auth')->forgetGuards();

        // El mismo token ya no sirve.
        $this->withToken($token)
            ->getJson('/api/v1/me')
            ->assertStatus(401);
    }

    public function test_login_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/login', ['email' => 'nobody@api.example.com', 'password' => 'wrong'])
                ->assertStatus(401);
        }

        $this->postJson('/api/v1/login', ['email' => 'nobody@api.example.com', 'password' => 'wrong'])
            ->assertStatus(429);
    }
}
