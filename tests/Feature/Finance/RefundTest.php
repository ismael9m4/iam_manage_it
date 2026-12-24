<?php

namespace Tests\Feature\Finance;

use App\Enums\FinancialMovementType;
use App\Enums\RefundReasonCategory;
use App\Enums\RefundStatus;
use App\Services\Finance\BalanceService;
use App\Services\Finance\PaymentService;
use App\Services\Finance\RefundService;

class RefundTest extends FinanceTestCase
{
    public function test_refund_lifecycle_and_execution(): void
    {
        $client = $this->client();
        app(PaymentService::class)->create($client, 1000, 'Pago'); // saldo a favor 1000

        $service = app(RefundService::class);
        $refund = $service->create($client, 300, RefundReasonCategory::CreditBalance, 'Saldo a favor');

        $this->assertSame(RefundStatus::Pending, $refund->status);

        $service->approve($refund);
        $refund->refresh();
        $this->assertSame(RefundStatus::Approved, $refund->status);

        $service->execute($refund);
        $refund->refresh();
        $this->assertSame(RefundStatus::Executed, $refund->status);

        // El reintegro generó un movement type=refund (+) que reduce el saldo a favor.
        $this->assertNotNull($refund->movement);
        $this->assertSame(FinancialMovementType::Refund, $refund->movement->type);
        $this->assertSame('300.00', (string) $refund->movement->amount);

        $this->assertSame(-700.0, app(BalanceService::class)->saldo($client));
        $this->assertSame(700.0, app(BalanceService::class)->creditoDisponible($client));
    }

    public function test_refund_execute_requires_sufficient_credit(): void
    {
        $client = $this->client();
        app(PaymentService::class)->create($client, 200, 'Pago'); // solo 200 de crédito

        $service = app(RefundService::class);
        $refund = $service->create($client, 500, RefundReasonCategory::CreditBalance, 'Quiero 500');
        $service->approve($refund);

        $this->expectException(\LogicException::class);
        $service->execute($refund);
    }

    public function test_refund_cannot_execute_without_approval(): void
    {
        $client = $this->client();
        app(PaymentService::class)->create($client, 1000, 'Pago');

        $service = app(RefundService::class);
        $refund = $service->create($client, 100, RefundReasonCategory::CreditBalance, 'Directo');

        $this->expectException(\LogicException::class);
        $service->execute($refund);
    }

    public function test_refund_reject_after_approval(): void
    {
        $client = $this->client();
        app(PaymentService::class)->create($client, 1000, 'Pago');

        $service = app(RefundService::class);
        $refund = $service->create($client, 100, RefundReasonCategory::CreditBalance, 'Revisar');
        $service->approve($refund);
        $service->reject($refund, 'Se anula por política');

        $refund->refresh();
        $this->assertSame(RefundStatus::Rejected, $refund->status);
    }

    public function test_partial_refund_preserves_original_payment(): void
    {
        $client = $this->client();
        $payment = app(PaymentService::class)->create($client, 1000, 'Pago original');

        $service = app(RefundService::class);
        $refund = $service->create($client, 300, RefundReasonCategory::CreditBalance, 'Reintegro parcial');
        $service->approve($refund);
        $service->execute($refund);

        // El pago original permanece intacto; se agregó un movimiento nuevo.
        $payment->refresh();
        $this->assertSame(FinancialMovementType::Payment, $payment->type);
        $this->assertSame('-1000.00', (string) $payment->amount);

        $this->assertSame(
            2,
            $client->financialMovements()->count()
        );
    }
}
