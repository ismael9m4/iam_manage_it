<?php

namespace Tests\Feature\Finance;

use App\Services\Finance\AllocationService;
use App\Services\Finance\ChargeService;
use App\Services\Finance\PaymentService;

class AllocationTest extends FinanceTestCase
{
    private function helpers()
    {
        $charges = app(ChargeService::class);
        $payments = app(PaymentService::class);
        $allocations = app(AllocationService::class);

        return [$charges, $payments, $allocations];
    }

    public function test_one_to_one(): void
    {
        [$charges, $payments, $allocations] = $this->helpers();
        $client = $this->client();
        $charge = $charges->createManual($client, 1000, 'Cuota');
        $payment = $payments->create($client, 1000, 'Pago');

        $allocations->allocate($payment, $charge, 1000);

        $charge->refresh();
        $this->assertSame(0.0, $charge->pendingAmount());
        $this->assertSame(0.0, $allocations->availableOnSource($payment));
    }

    public function test_one_payment_many_charges(): void
    {
        [$charges, $payments, $allocations] = $this->helpers();
        $client = $this->client();
        $c1 = $charges->createManual($client, 600, 'A');
        $c2 = $charges->createManual($client, 400, 'B');
        $payment = $payments->create($client, 1000, 'Pago');

        $allocations->allocate($payment, $c1, 600);
        $allocations->allocate($payment, $c2, 400);

        $this->assertSame(0.0, $allocations->availableOnSource($payment));
    }

    public function test_many_payments_one_charge(): void
    {
        [$charges, $payments, $allocations] = $this->helpers();
        $client = $this->client();
        $charge = $charges->createManual($client, 1000, 'Cuota');

        $allocations->allocate($payments->create($client, 400, 'P1'), $charge, 400);
        $allocations->allocate($payments->create($client, 600, 'P2'), $charge, 600);

        $charge->refresh();
        $this->assertSame(0.0, $charge->pendingAmount());
    }

    public function test_cannot_allocate_more_than_available_on_source(): void
    {
        [$charges, $payments, $allocations] = $this->helpers();
        $client = $this->client();
        $charge = $charges->createManual($client, 2000, 'Cuota');
        $payment = $payments->create($client, 500, 'Pago');

        $this->expectException(\LogicException::class);
        $allocations->allocate($payment, $charge, 600);
    }

    public function test_cannot_allocate_more_than_charge_pending(): void
    {
        [$charges, $payments, $allocations] = $this->helpers();
        $client = $this->client();
        $charge = $charges->createManual($client, 500, 'Cuota');
        $payment = $payments->create($client, 2000, 'Pago');

        $this->expectException(\LogicException::class);
        $allocations->allocate($payment, $charge, 600);
    }

    public function test_cannot_allocate_to_non_charge(): void
    {
        [$charges, $payments, $allocations] = $this->helpers();
        $client = $this->client();
        [$payment, $payment2] = [$payments->create($client, 500, 'P1'), $payments->create($client, 500, 'P2')];

        $this->expectException(\LogicException::class);
        $allocations->allocate($payment2, $payment, 100);
    }

    public function test_reversing_allocation_restores_source_and_charge(): void
    {
        [$charges, $payments, $allocations] = $this->helpers();
        $client = $this->client();
        $charge = $charges->createManual($client, 1000, 'Cuota');
        $payment = $payments->create($client, 500, 'Pago');

        $allocation = $allocations->allocate($payment, $charge, 300);

        $charge->refresh();
        $payment->refresh();
        $this->assertSame(300.0, $charge->paidAmount());
        $this->assertSame(700.0, $charge->pendingAmount());
        $this->assertSame(200.0, $allocations->availableOnSource($payment));

        // Revertir libera el crédito de la fuente y el restante del cargo (append-only).
        $allocations->reverse($allocation->refresh(), 'Asignación errónea');

        $charge->refresh();
        $payment->refresh();
        $this->assertSame(0.0, $charge->paidAmount());
        $this->assertSame(1000.0, $charge->pendingAmount());
        $this->assertSame(500.0, $allocations->availableOnSource($payment));
        $this->assertSame(1000.0, $allocations->remainingOnCharge($charge));
    }

    public function test_payment_allocation_is_append_only(): void
    {
        [$charges, $payments, $allocations] = $this->helpers();
        $client = $this->client();
        $charge = $charges->createManual($client, 1000, 'Cuota');
        $payment = $payments->create($client, 500, 'Pago');

        $allocation = $allocations->allocate($payment, $charge, 300);

        $this->expectException(\LogicException::class);
        $allocation->update(['amount' => 999]);
    }

    public function test_payment_allocation_cannot_be_deleted(): void
    {
        [$charges, $payments, $allocations] = $this->helpers();
        $client = $this->client();
        $charge = $charges->createManual($client, 1000, 'Cuota');
        $payment = $payments->create($client, 500, 'Pago');

        $allocation = $allocations->allocate($payment, $charge, 300);

        $this->expectException(\LogicException::class);
        $allocation->delete();
    }
}
