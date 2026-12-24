<?php

namespace Tests\Feature\Modules;

use App\Models\Module;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ModuleGatingTest extends TestCase
{
    use RefreshDatabase;

    private function createActiveUser(): User
    {
        $org = Organization::firstOrCreate(
            ['tax_id' => '20-77777777-7'],
            ['name' => 'Test Org', 'active' => true]
        );

        return User::create([
            'organization_id' => $org->id,
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
            'active' => true,
        ]);
    }

    private function registerTestRoute(string $moduleKey): void
    {
        Route::middleware(['auth', "module.active:{$moduleKey}"])
            ->get("/test/{$moduleKey}", fn () => response('ok'))
            ->name("{$moduleKey}.index");
    }

    public function test_disabled_module_blocks_access(): void
    {
        Module::create([
            'key' => 'test_module',
            'name' => 'Test Module',
            'enabled' => false,
            'sort_order' => 99,
        ]);

        $this->registerTestRoute('test_module');

        $user = $this->createActiveUser();
        $this->actingAs($user);

        $response = $this->get('/test/test_module');
        $response->assertStatus(403);
    }

    public function test_enabled_module_allows_access(): void
    {
        Module::create([
            'key' => 'test_module',
            'name' => 'Test Module',
            'enabled' => true,
            'sort_order' => 99,
        ]);

        $this->registerTestRoute('test_module');

        $user = $this->createActiveUser();
        $this->actingAs($user);

        $response = $this->get('/test/test_module');
        $response->assertStatus(200);
    }

    public function test_disabled_module_does_not_appear_in_navigation(): void
    {
        Module::create([
            'key' => 'hidden_module',
            'name' => 'Hidden Module',
            'enabled' => false,
            'sort_order' => 1,
        ]);

        Module::create([
            'key' => 'visible_module',
            'name' => 'Visible Module',
            'enabled' => true,
            'sort_order' => 2,
        ]);

        $modules = Module::enabled()->get();
        $this->assertTrue($modules->contains('key', 'visible_module'));
        $this->assertFalse($modules->contains('key', 'hidden_module'));
    }
}
