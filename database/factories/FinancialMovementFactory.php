<?php

namespace Database\Factories;

use App\Enums\FinancialMovementType;
use App\Models\Client;
use App\Models\FinancialMovement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FinancialMovement>
 */
class FinancialMovementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'type' => FinancialMovementType::Charge,
            'amount' => fake()->randomFloat(2, 1, 100000),
            'currency' => 'ARS',
            'occurred_at' => now(),
            'concept' => fake()->sentence(3),
            'created_by' => null,
        ];
    }

    /** Movimiento de tipo cargo (deuda, signo +). */
    public function charge(float $amount): static
    {
        return $this->state([
            'type' => FinancialMovementType::Charge,
            'amount' => abs($amount),
        ]);
    }

    /** Movimiento de tipo pago (dinero entrante, signo −). */
    public function payment(float $amount): static
    {
        return $this->state([
            'type' => FinancialMovementType::Payment,
            'amount' => -abs($amount),
        ]);
    }

    /** Crédito/nota de crédito (disminuye deuda, signo −). */
    public function credit(float $amount): static
    {
        return $this->state([
            'type' => FinancialMovementType::Credit,
            'amount' => -abs($amount),
        ]);
    }

    /** Débito/nota de débito (aumenta deuda, signo +). */
    public function debit(float $amount): static
    {
        return $this->state([
            'type' => FinancialMovementType::Debit,
            'amount' => abs($amount),
        ]);
    }

    /** Reintegro ejecutado (consume saldo a favor, signo +). */
    public function refundMovement(float $amount): static
    {
        return $this->state([
            'type' => FinancialMovementType::Refund,
            'amount' => abs($amount),
        ]);
    }
}
