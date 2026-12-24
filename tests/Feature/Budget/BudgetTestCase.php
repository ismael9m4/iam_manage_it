<?php

namespace Tests\Feature\Budget;

use App\Enums\BudgetStatus;
use App\Enums\ClientType;
use App\Models\Budget;
use App\Models\Client;
use App\Models\DocumentSequence;
use App\Models\Equipment;
use App\Models\EquipmentType;
use App\Models\Module;
use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\SparePart;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

abstract class BudgetTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableModules(['budgets', 'spare_parts']);

        // BudgetService genera PRE- vía DocumentSequence (D017); OS- al convertir (#29).
        DocumentSequence::firstOrCreate(['prefix' => 'PRE'], ['next_number' => 1]);
        DocumentSequence::firstOrCreate(['prefix' => 'OS'], ['next_number' => 1]);
    }

    protected function enableModules(array $keys): void
    {
        foreach ($keys as $index => $key) {
            Module::firstOrCreate(
                ['key' => $key],
                ['name' => ucfirst($key), 'enabled' => true, 'sort_order' => $index + 1]
            );
        }
    }

    protected function userWith(array $permissions, string $roleName = 'operator'): User
    {
        $org = Organization::firstOrCreate(
            ['tax_id' => '20-12345678-9'],
            ['name' => 'Test Org', 'active' => true]
        );

        $role = Role::firstOrCreate(['name' => $roleName], ['description' => "Role {$roleName}"]);

        foreach ($permissions as $permissionName) {
            $permission = Permission::firstOrCreate(['name' => $permissionName]);
            $role->permissions()->syncWithoutDetaching($permission->id);
        }

        $user = User::create([
            'organization_id' => $org->id,
            'name' => 'Test User',
            'email' => $roleName.uniqid().'@example.com',
            'password' => 'password',
            'active' => true,
        ]);
        $user->roles()->attach($role);

        return $user;
    }

    protected function client(): Client
    {
        return Client::factory()->create();
    }

    /**
     * Company client with an explicit trade/company name (search picker assertions).
     */
    protected function companyClient(string $name): Client
    {
        return Client::factory()->create([
            'type' => ClientType::Company,
            'company_name' => $name,
            'trade_name' => $name,
            'first_name' => null,
            'last_name' => null,
        ]);
    }

    protected function equipment(?Client $owner = null): Equipment
    {
        $typeName = 'Tipo '.Str::uuid()->toString();
        $type = EquipmentType::factory()->create(['name' => $typeName, 'slug' => Str::slug($typeName)]);

        return Equipment::factory()->create([
            'equipment_type_id' => $type->id,
            'owner_client_id' => $owner?->id,
        ]);
    }

    protected function supplier(): Supplier
    {
        return Supplier::factory()->create();
    }

    protected function sparePart(int $price = 1000): SparePart
    {
        return SparePart::factory()->create(['price' => $price]);
    }

    protected function budget(array $overrides = []): Budget
    {
        return Budget::factory()->create($overrides);
    }

    protected function sentBudget(array $overrides = []): Budget
    {
        return Budget::factory()->state(['status' => BudgetStatus::Sent])->create($overrides);
    }

    protected function approvedBudget(array $overrides = []): Budget
    {
        return Budget::factory()->approved()->create($overrides);
    }

    protected function rejectedBudget(array $overrides = []): Budget
    {
        return Budget::factory()->rejected()->create($overrides);
    }

    protected function expiredBudget(array $overrides = []): Budget
    {
        return Budget::factory()->expired()->create($overrides);
    }

    protected function convertedBudget(array $overrides = []): Budget
    {
        return Budget::factory()->converted()->create($overrides);
    }

    /**
     * Payload HTTP válido para budget.store / budget.update (items = snapshot #27/#29).
     * Quien sobreescriba 'items' debe aportar líneas válidas (spare_part_id incluido).
     */
    protected function budgetPayload(array $data = []): array
    {
        $part = SparePart::factory()->create(['price' => 1500]);

        return array_merge([
            'client_id' => $this->client()->id,
            'issue_date' => now()->toDateString(),
            'valid_until' => now()->addDays(10)->toDateString(),
            'currency' => 'ARS',
            'discount_total' => 0,
            'tax_rate' => 21,
            'notes' => 'Presupuesto de test',
            'items' => [
                ['kind' => 'labor', 'description' => 'Mano de obra', 'quantity' => 2, 'unit_price' => 5000, 'discount_pct' => 0],
                ['kind' => 'spare_part', 'spare_part_id' => $part->id, 'description' => '', 'quantity' => 1, 'unit_price' => $part->price, 'discount_pct' => 0],
            ],
        ], $data);
    }

    protected function createBudgetViaHttp(User $user, array $payload): Budget
    {
        $response = $this->actingAs($user)->post(route('budgets.store'), $payload);
        $response->assertRedirect();

        return Budget::latest('id')->first();
    }
}
