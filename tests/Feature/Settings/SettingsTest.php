<?php

namespace Tests\Feature\Settings;

use App\Models\Organization;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    private function createAdminUser(): User
    {
        $org = Organization::firstOrCreate(
            ['tax_id' => '20-66666666-6'],
            ['name' => 'Test Org', 'active' => true]
        );

        return User::create([
            'organization_id' => $org->id,
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
            'active' => true,
        ]);
    }

    public function test_settings_can_be_read(): void
    {
        Setting::create(['key' => 'test.key', 'value' => 'test_value', 'group' => 'general']);
        $value = Setting::get('test.key');
        $this->assertEquals('test_value', $value);
    }

    public function test_settings_can_be_written(): void
    {
        Setting::set('new.key', ['nested' => true], 'general');
        $value = Setting::get('new.key');
        $this->assertEquals(['nested' => true], $value);
    }

    public function test_settings_returns_default_when_missing(): void
    {
        $value = Setting::get('nonexistent.key', 'default');
        $this->assertEquals('default', $value);
    }
}
