<?php

namespace Database\Factories;

use App\Models\FinancialMovement;
use App\Models\PaymentAllocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentAllocation>
 */
class PaymentAllocationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'charge_movement_id' => FinancialMovement::factory()->charge(100),
            'source_movement_id' => FinancialMovement::factory()->payment(100),
            'amount' => 50,
            'allocated_at' => now(),
            'created_at' => now(),
        ];
    }
}
