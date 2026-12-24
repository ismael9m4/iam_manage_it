<?php

namespace Tests\Feature\Finance;

use App\Enums\FinancialMovementType;
use App\Services\Finance\AllocationService;
use App\Services\Finance\ChargeService;
use App\Services\Finance\FinancialLedger;
use App\Services\Finance\PaymentService;

class ChargeTest extends FinanceTestCase
{
    public function test_manual_charge_creates_positive_movement(): void
    {
        $client = $this->client();

        $charge = app(ChargeService::class)->createManual($client, 1000, 'Cuota', ['due_date' => now()->addMonth()->toDateString()]);

        $this->assertSame(FinancialMovementType::Charge, $charge->type);
        $this->assertSame('1000.00', (string) $charge->amount);
        $this->assertTrue($charge->isCharge());
    }

    public function test_charge_sign_is_positive_after_ledger(): void
    {
        $client = $this->client();
        $movement = app(FinancialLedger::class)->create($client, FinancialMovementType::Charge, 500, ['concept' => 'Cuota']);

        $this->assertTrue($movement->amount > 0);
        $this->assertSame('500.00', (string) $movement->amount);
    }

    public function test_charge_original_amount_is_not_modified_by_allocations(): void
    {
        $client = $this->client();
        $chargeService = app(ChargeService::class);
        $charge = $chargeService->createManual($client, 1000, 'Cuota');

        $payment = app(PaymentService::class)->create($client, 400, 'Pago');
        app(AllocationService::class)->allocate($payment, $charge, 400);

        $charge->refresh();
        $this->assertSame('1000.00', (string) $charge->amount);
        $this->assertSame(400.0, $charge->paidAmount());
        $this->assertSame(600.0, $charge->pendingAmount());
    }

    public function test_charge_status_derived_from_allocations(): void
    {
        $client = $this->client();
        $chargeService = app(ChargeService::class);
        $allocationService = app(AllocationService::class);
        $paymentService = app(PaymentService::class);

        $charge = $chargeService->createManual($client, 1000, 'Cuota');
        $this->assertSame('pending', $charge->charge_status?->value);

        // Parcial.
        $payment = $paymentService->create($client, 400, 'Pago');
        $allocationService->allocate($payment, $charge, 400);
        $charge->refresh();
        $this->assertSame('partial', $charge->charge_status->value);

        // Pago total → paid.
        $payment2 = $paymentService->create($client, 600, 'Pago');
        $allocationService->allocate($payment2, $charge, 600);
        $charge->refresh();
        $this->assertSame('paid', $charge->charge_status->value);
    }

    public function test_charge_cannot_be_zero_or_negative(): void
    {
        $client = $this->client();

        $this->expectException(\InvalidArgumentException::class);
        app(FinancialLedger::class)->create($client, FinancialMovementType::Charge, 0, ['concept' => 'Nulo']);
    }
}
