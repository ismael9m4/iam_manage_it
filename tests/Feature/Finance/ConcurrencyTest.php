<?php

namespace Tests\Feature\Finance;

use App\Services\Finance\AllocationService;
use App\Services\Finance\ChargeService;
use App\Services\Finance\PaymentService;

/**
 * Protección contra sobre-asignación (concurrencia, §8).
 *
 * La protección real descansa en locks pesimistas `SELECT ... FOR UPDATE` dentro de una
 * transacción (AllocationService). En SQLite (suite por defecto) no es posible reproducir la
 * ejecución verdaderamente paralela; este test verifica el INVARIANTE a nivel de aplicación:
 * dos intentos de asignar sobre la misma fuente/cargo, uno tras otro, NO superan los límites.
 *
 * La convalidación de concurrencia real se prepara en tests/Integration/PostgresFinanceSchemaTest
 * (PostgreSQL) — ver PHASE-2-CLOSURE.md "Concurrencia".
 */
class ConcurrencyTest extends FinanceTestCase
{
    public function test_double_allocation_cannot_exceed_source(): void
    {
        $client = $this->client();
        $charges = app(ChargeService::class);
        $payments = app(PaymentService::class);
        $allocations = app(AllocationService::class);

        $charge = $charges->createManual($client, 200, 'Cuota'); // cargo 200
        $payment = $payments->create($client, 100, 'Pago');      // fuente 100

        // Request A intenta asignar 70 → éxito.
        $allocations->allocate($payment, $charge, 70);

        // Request B intenta asignar 70 simultáneamente → debe fallar (la fuente solo admite 30).
        $this->expectException(\LogicException::class);
        $allocations->allocate($payment, $charge, 70);
    }

    public function test_double_allocation_cannot_exceed_charge(): void
    {
        $client = $this->client();
        $charges = app(ChargeService::class);
        $payments = app(PaymentService::class);
        $allocations = app(AllocationService::class);

        $charge = $charges->createManual($client, 100, 'Cuota');
        $p1 = $payments->create($client, 100, 'P1');
        $p2 = $payments->create($client, 100, 'P2');

        $allocations->allocate($p1, $charge, 70);

        $this->expectException(\LogicException::class);
        $allocations->allocate($p2, $charge, 70);
    }

    public function test_total_allocated_never_exceeds_payment(): void
    {
        $client = $this->client();
        $charges = app(ChargeService::class);
        $payments = app(PaymentService::class);
        $allocations = app(AllocationService::class);

        $payment = $payments->create($client, 100, 'Pago'); // fuente 100
        $c1 = $charges->createManual($client, 100, 'C1');
        $c2 = $charges->createManual($client, 100, 'C2');

        $allocations->allocate($payment, $c1, 60);

        // Solo quedan 40 en la fuente; asignar 50 a C2 debe fallar.
        $this->expectException(\LogicException::class);
        $allocations->allocate($payment, $c2, 50);
    }
}
