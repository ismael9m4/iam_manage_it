<?php

namespace Tests\Feature\Finance;

use App\Enums\AffiliationStatus;
use App\Enums\FinancialStatus;
use App\Models\Affiliation;
use App\Models\Setting;
use App\Services\Finance\ChargeService;
use App\Services\Finance\FinancialStateEngine;
use App\Services\Finance\PaymentService;

/**
 * La morosidad es una condición derivada de la situación financiera (D022).
 * Junta JAMÁS toca affiliations.status (la afiliación conserva su máquina de estados).
 */
class MorosidadTest extends FinanceTestCase
{
    public function test_delinquent_does_not_touch_affiliation_status(): void
    {
        $client = $this->client();
        $affiliation = Affiliation::factory()->create([
            'client_id' => $client->id,
            'status' => AffiliationStatus::Active,
        ]);

        // Cargo vencido (due_date en el pasado) y sin pagar → moroso.
        app(ChargeService::class)->createManual($client, 1000, 'Cuota vencida', [
            'due_date' => now()->subDays(10)->toDateString(),
        ]);

        $status = app(FinancialStateEngine::class)->recompute($client, 'cargo vencido');

        $this->assertSame(FinancialStatus::Delinquent, $status);

        // La afiliación permanece activa y sin estado 'moroso'.
        $affiliation->refresh();
        $this->assertSame(AffiliationStatus::Active, $affiliation->status);
    }

    public function test_overdue_not_yet_delinquent_with_grace(): void
    {
        $client = $this->client();
        $engine = app(FinancialStateEngine::class);

        app(ChargeService::class)->createManual($client, 500, 'Cuota', [
            'due_date' => now()->subDays(2)->toDateString(),
        ]);

        // Grace days = 5 → aún no delinquente, solo overdue.
        Setting::set('financial.grace_days', 5);

        $status = $engine->recompute($client, 'vencido en gracia');
        $this->assertSame(FinancialStatus::Overdue, $status);
    }

    public function test_in_favor_when_credit_balance(): void
    {
        $client = $this->client();
        app(PaymentService::class)->create($client, 500, 'Pago');

        $status = app(FinancialStateEngine::class)->recompute($client, 'saldo a favor');
        $this->assertSame(FinancialStatus::InFavor, $status);
    }

    public function test_state_history_logged_on_change(): void
    {
        $client = $this->client();
        $engine = app(FinancialStateEngine::class);

        app(ChargeService::class)->createManual($client, 1000, 'Cuota');
        $engine->recompute($client, 'primero');

        $this->assertSame(1, $client->financialStateHistories()->count());
    }
}
