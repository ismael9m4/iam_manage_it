<?php

namespace Tests\Feature\Finance;

use App\Enums\FinancialMovementType;
use App\Services\Finance\BalanceService;
use App\Services\Finance\ChargeService;
use App\Services\Finance\CreditDebitService;
use App\Services\Finance\PaymentService;

class CreditDebitAdjustTest extends FinanceTestCase
{
    public function test_credit_decreases_debt(): void
    {
        $client = $this->client();
        $cd = app(CreditDebitService::class);

        $movement = $cd->credit($client, 100, 'Bonificación', 'bonification');

        $this->assertSame(FinancialMovementType::Credit, $movement->type);
        $this->assertSame('-100.00', (string) $movement->amount);
    }

    public function test_debit_increases_debt(): void
    {
        $client = $this->client();
        $cd = app(CreditDebitService::class);

        $movement = $cd->debit($client, 50, 'Recargo', 'surcharge');

        $this->assertSame(FinancialMovementType::Debit, $movement->type);
        $this->assertSame('50.00', (string) $movement->amount);
    }

    public function test_adjust_creates_corrective_movement_without_touching_original(): void
    {
        $client = $this->client();
        $cd = app(CreditDebitService::class);
        $charges = app(ChargeService::class);

        $original = $charges->createManual($client, 1000, 'Cuota', ['affiliation_id' => null]);

        $adjustment = $cd->adjust($client, 200, 'Ajuste', $original, 'adjustment', 'Corrección');

        $this->assertSame(FinancialMovementType::Adjustment, $adjustment->type);
        $this->assertSame('200.00', (string) $adjustment->amount);
        $this->assertSame($original->id, $adjustment->corrects_movement_id);
        $this->assertSame('adjustment', $adjustment->correction_kind);

        // El original NO fue modificado.
        $original->refresh();
        $this->assertSame('1000.00', (string) $original->amount);
    }

    public function test_adjust_negative_and_zero(): void
    {
        $client = $this->client();
        $cd = app(CreditDebitService::class);

        $adjustment = $cd->adjust($client, -50, 'Nota de crédito', null, 'adjustment', 'N/C');
        $this->assertSame('-50.00', (string) $adjustment->amount);

        $this->expectException(\InvalidArgumentException::class);
        $cd->adjust($client, 0, 'Cero', null, 'adjustment', 'Cero');
    }

    public function test_complex_reconstruction_matches_formula(): void
    {
        $client = $this->client();
        $cd = app(CreditDebitService::class);
        $charges = app(ChargeService::class);
        $payments = app(PaymentService::class);

        // Escenario §14: Cargo 1000, Pago 400, Pago 300, Crédito 100, Débito 50, Reintegro 100.
        $charges->createManual($client, 1000, 'Cargo');
        $payments->create($client, 400, 'Pago');
        $payments->create($client, 300, 'Pago');
        $cd->credit($client, 100, 'Crédito', 'bonification');
        $cd->debit($client, 50, 'Débito', 'surcharge');

        // La fórmula D013 de saldo es la única fuente: SUM(amount).
        // Cargo +1000, pagos −400 −300 = −700, crédito −100, débito +50 → saldo = 1000−700−100+50 = 250.
        $saldo = app(BalanceService::class)->saldo($client);
        $this->assertSame(250.0, $saldo);
        $this->assertSame(250.0, app(BalanceService::class)->reconstruct($client));
    }
}
