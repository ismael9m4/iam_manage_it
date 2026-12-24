<?php

namespace Tests\Feature\Finance;

use App\Enums\FinancialMovementType;
use App\Services\Finance\AllocationService;
use App\Services\Finance\BalanceService;
use App\Services\Finance\ChargeService;
use App\Services\Finance\PaymentService;

class PaymentTest extends FinanceTestCase
{
    public function test_payment_creates_negative_movement(): void
    {
        $client = $this->client();

        $payment = app(PaymentService::class)->create($client, 500, 'Pago');

        $this->assertSame(FinancialMovementType::Payment, $payment->type);
        $this->assertSame('-500.00', (string) $payment->amount);
    }

    public function test_payment_has_pay_reference(): void
    {
        $client = $this->client();

        $payment = app(PaymentService::class)->create($client, 500, 'Pago');

        $this->assertNotEmpty($payment->reference);
        $this->assertStringStartsWith('PAY-', $payment->reference);
    }

    public function test_unapplied_payment_reflects_as_credit_balance(): void
    {
        $client = $this->client();

        app(PaymentService::class)->create($client, 700, 'Pago no aplicado');

        $this->assertSame(-700.0, app(BalanceService::class)->saldo($client));
        $this->assertSame(0.0, app(BalanceService::class)->deudaReal($client));
        $this->assertSame(700.0, app(BalanceService::class)->creditoDisponible($client));
    }

    public function test_payment_partial_and_multiple(): void
    {
        $client = $this->client();
        $charges = app(ChargeService::class);
        $payments = app(PaymentService::class);

        $chargeA = $charges->createManual($client, 1000, 'Cuota A');
        $chargeB = $charges->createManual($client, 500, 'Cuota B');

        // Un pago aplicado a varios cargos (1 → N) y otro pago parcial.
        $payment1 = $payments->create($client, 800, 'Pago parcial');
        $payment2 = $payments->create($client, 400, 'Pago adicional');

        $allocations = app(AllocationService::class);
        $allocations->allocate($payment1, $chargeA, 600);
        $allocations->allocate($payment1, $chargeB, 200);
        $allocations->allocate($payment2, $chargeA, 400);

        $chargeA->refresh();
        $chargeB->refresh();

        $this->assertSame(0.0, $chargeA->pendingAmount());
        $this->assertSame(300.0, $chargeB->pendingAmount());
        $this->assertSame('paid', $chargeA->charge_status->value);
        $this->assertSame('partial', $chargeB->charge_status->value);
    }
}
