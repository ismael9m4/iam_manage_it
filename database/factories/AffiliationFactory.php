<?php

namespace Database\Factories;

use App\Enums\AffiliationStatus;
use App\Enums\BillingFrequency;
use App\Enums\ChargingMode;
use App\Models\Affiliation;
use App\Models\Client;
use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Affiliation>
 */
class AffiliationFactory extends Factory
{
    public function definition(): array
    {
        $plan = Plan::factory()->create();

        // monthly_amount CONGELADO al contratar (D023); no depende del plan actual.
        return [
            'client_id' => Client::factory(),
            'plan_id' => $plan->id,
            'start_date' => fake()->dateTimeBetween('-3 years', 'now')->format('Y-m-d'),
            'status' => AffiliationStatus::Active,
            'monthly_amount' => $plan->monthly_price,
            'billing_frequency' => BillingFrequency::Monthly,
            'charging_mode' => ChargingMode::Advance,
            'billing_day' => fake()->numberBetween(1, 28),
            // D01/D05 (F9-C): fixture coherente con el cliente (se corrige en afterCreating).
            'document_type' => 'dni',
            'affiliation_number' => null,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Affiliation $affiliation): void {
            $client = $affiliation->client;

            if (! $client) {
                return;
            }

            $type = $client->isCompany() ? 'cuit' : ($affiliation->document_type === 'cuit' ? 'cuit' : 'dni');
            $dni = is_string($client->dni) ? preg_replace('/\D/', '', $client->dni) : null;
            $cuit = is_string($client->cuit) ? preg_replace('/\D/', '', $client->cuit) : null;

            if ($type === 'cuit' && ! $cuit) {
                $type = 'dni';
            }
            if ($type === 'dni' && ! $dni) {
                $type = 'cuit';
            }

            $number = $type === 'cuit' ? $cuit : $dni;

            if ($affiliation->document_type === $type && $affiliation->affiliation_number === $number) {
                return;
            }

            $affiliation->forceFill([
                'document_type' => $type,
                'affiliation_number' => $number,
            ])->saveQuietly();
        });
    }

    public function suspended(): static
    {
        return $this->state(['status' => AffiliationStatus::Suspended]);
    }

    public function cancelled(): static
    {
        return $this->state(['status' => AffiliationStatus::Cancelled]);
    }

    public function finished(): static
    {
        return $this->state(['status' => AffiliationStatus::Finished]);
    }
}
