<?php

namespace Tests\Feature\Audit;

use App\Models\AuditLog;
use App\Models\Organization;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(): User
    {
        $org = Organization::firstOrCreate(
            ['tax_id' => '20-55555555-5'],
            ['name' => 'Test Org', 'active' => true]
        );

        return User::create([
            'organization_id' => $org->id,
            'name' => 'Audit User',
            'email' => 'audit@example.com',
            'password' => bcrypt('password'),
            'active' => true,
        ]);
    }

    public function test_audit_log_can_be_created(): void
    {
        $user = $this->createUser();

        $log = AuditLogger::log(
            action: 'test_action',
            module: 'test_module',
            request: request()->setUserResolver(fn () => $user),
        );

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'test_action',
            'module' => 'test_module',
        ]);
    }

    public function test_audit_log_cannot_be_updated(): void
    {
        $log = AuditLog::create([
            'action' => 'test',
            'actor_type' => 'system',
        ]);

        $this->expectException(\LogicException::class);
        $log->update(['action' => 'modified']);
    }

    public function test_audit_log_cannot_be_deleted(): void
    {
        $log = AuditLog::create([
            'action' => 'test',
            'actor_type' => 'system',
        ]);

        $this->expectException(\LogicException::class);
        $log->delete();
    }

    public function test_audit_log_records_subject_polymorphically(): void
    {
        $org = Organization::create([
            'name' => 'Audit Subject Test',
            'active' => true,
        ]);

        $log = AuditLogger::log(
            action: 'created',
            subject: $org,
            valuesAfter: $org->getAttributes(),
        );

        $this->assertEquals('App\Models\Organization', $log->subject_type);
        $this->assertEquals($org->id, $log->subject_id);
    }
}
