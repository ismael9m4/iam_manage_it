<?php

namespace Tests\Unit;

use App\Models\EquipmentType;
use App\Models\Plan;
use App\Models\PlanItem;
use App\Services\AffiliationCoverage;
use PHPUnit\Framework\TestCase;

class AffiliationCoverageTest extends TestCase
{
    private function makePlan(): Plan
    {
        return new Plan(['monthly_price' => 1000, 'active' => true]);
    }

    private function planWithItems(array $items): Plan
    {
        $plan = $this->makePlan();

        // Sin acceso a factory (unit test sin app), inyectamos items en el modelo.
        $plan->setRelation('items', collect(array_map(function (array $item) {
            $planItem = new PlanItem([
                'equipment_type_id' => $item['id'],
                'quantity' => $item['limit'],
            ]);
            $planItem->setRelation('equipmentType', new EquipmentType(['name' => $item['name']]));

            return $planItem;
        }, $items)));

        return $plan;
    }

    public function test_no_excedente_when_counts_within_limits(): void
    {
        $plan = $this->planWithItems([
            ['id' => 1, 'limit' => 10, 'name' => 'PC'],
            ['id' => 2, 'limit' => 2, 'name' => 'Servidor'],
        ]);

        $result = (new AffiliationCoverage)->analyze($plan, ['1' => 8, '2' => 2]);

        $this->assertFalse($result['has_excedente']);
        $this->assertSame(10, $result['total_covered']);
        $this->assertSame(0, $result['total_excedente']);
    }

    public function test_detects_excedente_over_limit(): void
    {
        $plan = $this->planWithItems([
            ['id' => 1, 'limit' => 10, 'name' => 'PC'],
            ['id' => 2, 'limit' => 2, 'name' => 'Servidor'],
        ]);

        $result = (new AffiliationCoverage)->analyze($plan, ['1' => 13, '2' => 2]);

        $this->assertTrue($result['has_excedente']);
        $this->assertSame(12, $result['total_covered']);
        $this->assertSame(3, $result['total_excedente']);

        $excedentes = $result['excedentes'];
        $this->assertCount(1, $excedentes);
        $this->assertSame(3, $excedentes->first()['excedente']);
    }

    public function test_excedente_multiple_lines(): void
    {
        $plan = $this->planWithItems([
            ['id' => 1, 'limit' => 5, 'name' => 'PC'],
            ['id' => 2, 'limit' => 3, 'name' => 'Notebook'],
        ]);

        $result = (new AffiliationCoverage)->analyze($plan, ['1' => 7, '2' => 6]);

        $this->assertTrue($result['has_excedente']);
        $this->assertSame(8, $result['total_covered']);
        $this->assertSame(5, $result['total_excedente']);
        $this->assertCount(2, $result['excedentes']);
    }

    public function test_missing_equipment_counts_as_zero(): void
    {
        $plan = $this->planWithItems([
            ['id' => 1, 'limit' => 10, 'name' => 'PC'],
        ]);

        $result = (new AffiliationCoverage)->analyze($plan, []);

        $this->assertFalse($result['has_excedente']);
        $this->assertSame(0, $result['total_covered']);
    }
}
