<?php

namespace Tests\Integration;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * F9-E — Restricciones de BD de agenda_visibility_grants en PostgreSQL:
 * - CHECK (grantor_user_id <> grantee_user_id): no se puede delegar a sí mismo.
 * - UNIQUE (grantor_user_id, grantee_user_id): una delegación por par (idempotencia).
 * - Control positivo: pares distintos conviven.
 */
class PostgresAgendaVisibilitySchemaTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        $org = Organization::firstOrCreate(
            ['tax_id' => '20-12345678-9'],
            ['name' => 'Test Org', 'active' => true]
        );

        return User::create([
            'organization_id' => $org->id,
            'name' => 'Test User',
            'email' => 'u'.uniqid().'@example.com',
            'password' => 'password',
            'active' => true,
        ]);
    }

    private function grantRow(int $grantorId, int $granteeId, int $createdBy): array
    {
        return [
            'grantor_user_id' => $grantorId,
            'grantee_user_id' => $granteeId,
            'created_by' => $createdBy,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    public function test_self_grant_check_is_enforced(): void
    {
        $grantor = $this->user();

        $this->expectException(QueryException::class);
        DB::table('agenda_visibility_grants')->insert($this->grantRow($grantor->id, $grantor->id, $grantor->id));
    }

    public function test_duplicate_grant_unique_is_enforced(): void
    {
        $grantor = $this->user();
        $grantee = $this->user();
        $admin = $this->user();

        DB::table('agenda_visibility_grants')->insert($this->grantRow($grantor->id, $grantee->id, $admin->id));

        $this->expectException(QueryException::class);
        DB::table('agenda_visibility_grants')->insert($this->grantRow($grantor->id, $grantee->id, $admin->id));
    }

    public function test_distinct_pairs_coexist(): void
    {
        $a = $this->user();
        $b = $this->user();
        $c = $this->user();
        $admin = $this->user();

        DB::table('agenda_visibility_grants')->insert($this->grantRow($a->id, $b->id, $admin->id));
        DB::table('agenda_visibility_grants')->insert($this->grantRow($a->id, $c->id, $admin->id));

        $this->assertSame(2, DB::table('agenda_visibility_grants')->where('grantor_user_id', $a->id)->count());
    }
}
