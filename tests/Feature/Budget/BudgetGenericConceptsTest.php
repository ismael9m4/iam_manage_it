<?php

namespace Tests\Feature\Budget;

use App\Models\BudgetItem;
use App\Models\User;
use App\Services\BudgetService;

/**
 * POST-F9 #1: presupuestos con conceptos genéricos NO-equipo.
 * Cada línea puede llevar equipo asociado opcional (propio del cliente), moneda propia
 * (NULL = hereda la cabecera), fecha y duración cuando correspondan (DECISIONS D056).
 */
class BudgetGenericConceptsTest extends BudgetTestCase
{
    private function allowedUser(): User
    {
        return $this->userWith([
            'budgets.view', 'budgets.create', 'budgets.update',
            'budgets.delete', 'budgets.send', 'budgets.approve', 'budgets.reject', 'budgets.convert',
        ]);
    }

    public function test_create_budget_with_generic_concept_without_equipment(): void
    {
        $data = $this->budgetPayload([
            'items' => [
                [
                    'kind' => 'labor',
                    'description' => 'Instalación de router en sucursal',
                    'quantity' => 1,
                    'unit_price' => 25000,
                    'discount_pct' => 0,
                    'currency' => 'USD',
                    'scheduled_date' => '2026-10-05',
                    'duration_minutes' => 120,
                ],
            ],
        ]);

        $budget = $this->createBudgetViaHttp($this->allowedUser(), $data);
        $item = $budget->items()->first();

        $this->assertNull($item->equipment_id);
        $this->assertSame('Instalación de router en sucursal', $item->description);
        $this->assertSame('USD', $item->currency);
        $this->assertSame('2026-10-05', $item->scheduled_date->toDateString());
        $this->assertSame(120, $item->duration_minutes);
    }

    public function test_create_budget_item_currency_defaults_to_budget_currency(): void
    {
        $budget = $this->createBudgetViaHttp($this->allowedUser(), $this->budgetPayload());
        $item = $budget->items()->first();

        // Sin moneda por línea: NULL (hereda la cabecera).
        $this->assertNull($item->currency);
        $this->assertSame('ARS', $budget->currency);
    }

    public function test_create_budget_item_accepts_equipment_of_same_client(): void
    {
        $client = $this->client();
        $equipment = $this->equipment($client);

        $budget = $this->createBudgetViaHttp($this->allowedUser(), $this->budgetPayload([
            'client_id' => $client->id,
            'items' => [
                ['kind' => 'labor', 'description' => 'Mantenimiento', 'quantity' => 1, 'unit_price' => 5000, 'discount_pct' => 0, 'equipment_id' => $equipment->id],
            ],
        ]));

        $item = $budget->items()->first();
        $this->assertEquals($equipment->id, $item->equipment_id);
    }

    public function test_create_budget_item_rejects_equipment_of_another_client(): void
    {
        $otherClient = $this->client();
        $foreign = $this->equipment($otherClient);
        $data = $this->budgetPayload([
            'items' => [
                ['kind' => 'labor', 'description' => 'Mantenimiento', 'quantity' => 1, 'unit_price' => 5000, 'discount_pct' => 0, 'equipment_id' => $foreign->id],
            ],
        ]);

        $this->actingAs($this->allowedUser())
            ->post(route('budgets.store'), $data)
            ->assertSessionHas('error');
    }

    public function test_create_budget_rejects_negative_duration(): void
    {
        $data = $this->budgetPayload([
            'items' => [
                ['kind' => 'labor', 'description' => 'Tarea', 'quantity' => 1, 'unit_price' => 100, 'discount_pct' => 0, 'duration_minutes' => -5],
            ],
        ]);

        $this->actingAs($this->allowedUser())
            ->post(route('budgets.store'), $data)
            ->assertSessionHasErrors('items.0.duration_minutes');
    }

    public function test_update_budget_item_fields_in_draft(): void
    {
        $user = $this->allowedUser();
        $budget = $this->createBudgetViaHttp($user, $this->budgetPayload());
        $oldItems = $budget->items()->pluck('id')->all();

        $this->actingAs($user)
            ->put(route('budgets.update', $budget), $this->budgetPayload([
                'items' => [
                    ['kind' => 'labor', 'description' => 'Tarea corregida', 'quantity' => 3, 'unit_price' => 2000, 'discount_pct' => 0, 'currency' => 'EUR', 'duration_minutes' => 90],
                ],
            ]))
            ->assertRedirect(route('budgets.show', $budget));

        $budget->refresh();
        // syncItems reemplaza las líneas completas: las viejas desaparecen.
        foreach ($oldItems as $id) {
            $this->assertDatabaseMissing('budget_items', ['id' => $id]);
        }
        $this->assertCount(1, $budget->items);
        $item = $budget->items()->first();
        $this->assertSame('Tarea corregida', $item->description);
        $this->assertSame('EUR', $item->currency);
        $this->assertSame(90, $item->duration_minutes);
        $this->assertSame(3, $item->quantity);
    }

    public function test_convert_attaches_item_equipment_to_service(): void
    {
        $user = $this->allowedUser();
        $client = $this->client();
        $headerEquipment = $this->equipment($client);
        $itemEquipment = $this->equipment($client);

        $budget = $this->createBudgetViaHttp($user, $this->budgetPayload([
            'client_id' => $client->id,
            'equipment_id' => $headerEquipment->id,
            'items' => [
                ['kind' => 'labor', 'description' => 'Instalación', 'quantity' => 1, 'unit_price' => 10000, 'discount_pct' => 0, 'equipment_id' => $itemEquipment->id],
            ],
        ]));

        $svc = app(BudgetService::class);
        $budget = $svc->send($budget, $user);
        $budget = $svc->approve($budget, $user);
        $budget = $svc->convert($budget, $user);

        $service = $budget->convertedService;
        $this->assertNotNull($service);
        $this->assertTrue($service->equipment->pluck('id')->contains($headerEquipment->id));
        $this->assertTrue($service->equipment->pluck('id')->contains($itemEquipment->id));
        $this->assertSame(2, $service->equipment()->count());
    }

    public function test_convert_does_not_duplicate_equipment_when_item_matches_header(): void
    {
        $user = $this->allowedUser();
        $client = $this->client();
        $equipment = $this->equipment($client);

        $budget = $this->createBudgetViaHttp($user, $this->budgetPayload([
            'client_id' => $client->id,
            'equipment_id' => $equipment->id,
            'items' => [
                ['kind' => 'labor', 'description' => 'Servicio', 'quantity' => 1, 'unit_price' => 10000, 'discount_pct' => 0, 'equipment_id' => $equipment->id],
            ],
        ]));

        $svc = app(BudgetService::class);
        $budget = $svc->send($budget, $user);
        $budget = $svc->approve($budget, $user);
        $budget = $svc->convert($budget, $user);

        $service = $budget->convertedService;
        $this->assertSame(1, $service->equipment()->count());
        $this->assertEquals($equipment->id, $service->equipment()->value('equipment_id'));
    }

    public function test_budget_item_immutability_still_blocks_edits_once_sent(): void
    {
        $budget = $this->sentBudget();
        $item = BudgetItem::create([
            'budget_id' => $budget->id,
            'kind' => 'labor',
            'description' => 'Línea',
            'quantity' => 1,
            'unit_price' => 10,
            'discount_pct' => 0,
            'currency' => 'ARS',
            'duration_minutes' => 30,
            'line_total' => 10,
        ]);

        $this->expectException(\LogicException::class);
        $item->update(['scheduled_date' => '2026-11-01']);
    }
}
