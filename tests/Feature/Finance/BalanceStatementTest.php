<?php

namespace Tests\Feature\Finance;

use App\Services\Finance\BalanceService;
use App\Services\Finance\ChargeService;
use App\Services\Finance\PaymentService;

class BalanceStatementTest extends FinanceTestCase
{
    public function test_saldo_positive_is_debt(): void
    {
        $client = $this->client();
        $charges = app(ChargeService::class);

        $charges->createManual($client, 1000, 'Cuota');

        $balance = app(BalanceService::class);
        $this->assertSame(1000.0, $balance->saldo($client));
        $this->assertSame(1000.0, $balance->deudaReal($client));
        $this->assertSame(0.0, $balance->creditoDisponible($client));
    }

    public function test_saldo_negative_is_credit(): void
    {
        $client = $this->client();
        app(PaymentService::class)->create($client, 500, 'Pago');

        $balance = app(BalanceService::class);
        $this->assertSame(-500.0, $balance->saldo($client));
        $this->assertSame(0.0, $balance->deudaReal($client));
        $this->assertSame(500.0, $balance->creditoDisponible($client));
    }

    public function test_saldo_reconstruction_matches(): void
    {
        $client = $this->client();
        $charges = app(ChargeService::class);
        $payments = app(PaymentService::class);

        $charges->createManual($client, 1000, 'Cargo');
        $charges->createManual($client, 250, 'Cargo');
        $payments->create($client, 400, 'Pago');
        $payments->create($client, 600, 'Pago');

        // 1000 + 250 − 400 − 600 = 250
        $balance = app(BalanceService::class);
        $this->assertSame(250.0, $balance->saldo($client));
        $this->assertSame(250.0, $balance->reconstruct($client));
    }

    public function test_statement_has_running_balance_and_paginates(): void
    {
        $client = $this->client();
        $charges = app(ChargeService::class);
        $payments = app(PaymentService::class);

        $charges->createManual($client, 1000, 'Cuota', ['occurred_at' => now()->subDays(2)]);
        $payments->create($client, 400, 'Pago', ['occurred_at' => now()->subDay()]);
        $charges->createManual($client, 100, 'Otro', ['occurred_at' => now()]);

        $balance = app(BalanceService::class);
        $paginator = $balance->statement($client, null, 25);

        $rows = $paginator->items();
        $this->assertCount(3, $rows);
        // running_balance debe ser 1000, luego 600, luego 700.
        $this->assertSame('1000.00', sprintf('%.2f', (float) $rows[0]->running_balance));
        $this->assertSame('600.00', sprintf('%.2f', (float) $rows[1]->running_balance));
        $this->assertSame('700.00', sprintf('%.2f', (float) $rows[2]->running_balance));
    }

    public function test_statement_direction_filter(): void
    {
        $client = $this->client();
        app(ChargeService::class)->createManual($client, 1000, 'Cuota');
        app(PaymentService::class)->create($client, 400, 'Pago');

        $balance = app(BalanceService::class);
        $this->assertCount(1, $balance->statement($client, 'in', 25)->items());
        $this->assertCount(1, $balance->statement($client, 'out', 25)->items());
        $this->assertCount(2, $balance->statement($client, null, 25)->items());
    }
}
