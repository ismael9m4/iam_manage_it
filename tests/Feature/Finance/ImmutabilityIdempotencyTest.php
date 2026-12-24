<?php

namespace Tests\Feature\Finance;

use App\Enums\FinancialMovementType;
use App\Models\FinancialMovement;
use App\Services\Finance\ChargeService;
use App\Services\Finance\FinancialLedger;
use App\Services\Finance\PaymentService;

class ImmutabilityIdempotencyTest extends FinanceTestCase
{
    public function test_movement_cannot_be_updated(): void
    {
        $client = $this->client();
        $movement = app(FinancialLedger::class)->create($client, FinancialMovementType::Charge, 100, ['concept' => 'Cuota']);

        $this->expectException(\LogicException::class);
        $movement->update(['amount' => 999]);
    }

    public function test_movement_cannot_be_deleted(): void
    {
        $client = $this->client();
        $movement = app(FinancialLedger::class)->create($client, FinancialMovementType::Charge, 100, ['concept' => 'Cuota']);

        $this->expectException(\LogicException::class);
        $movement->delete();
    }

    public function test_same_idempotency_key_creates_single_movement(): void
    {
        $client = $this->client();
        $ledger = app(FinancialLedger::class);
        $key = FinancialLedger::newIdempotencyKey();

        $first = $ledger->create($client, FinancialMovementType::Charge, 100, [
            'concept' => 'Cuota',
            'idempotency_key' => $key,
        ]);
        $second = $ledger->create($client, FinancialMovementType::Charge, 500, [
            'concept' => 'Duplicado',
            'idempotency_key' => $key,
        ]);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, FinancialMovement::count());
    }

    public function test_payment_idempotency_by_key(): void
    {
        $client = $this->client();
        $service = app(PaymentService::class);
        $key = FinancialLedger::newIdempotencyKey();

        $p1 = $service->create($client, 500, 'Pago', [], null, $key);
        $p2 = $service->create($client, 500, 'Pago', [], null, $key);

        $this->assertSame($p1->id, $p2->id);
        $this->assertSame(1, $client->financialMovements()->count());
    }

    public function test_charge_service_idempotency_by_key(): void
    {
        $client = $this->client();
        $service = app(ChargeService::class);
        $key = FinancialLedger::newIdempotencyKey();

        $c1 = $service->createManual($client, 250, 'Cuota', [], null, $key);
        $c2 = $service->createManual($client, 250, 'Cuota', [], null, $key);

        $this->assertSame($c1->id, $c2->id);
    }
}
