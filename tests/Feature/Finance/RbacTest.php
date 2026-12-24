<?php

namespace Tests\Feature\Finance;

use App\Enums\RefundReasonCategory;
use App\Models\Client;
use App\Services\Finance\ChargeService;
use App\Services\Finance\PaymentService;
use App\Services\Finance\RefundService;

/**
 * RBAC y seguridad por HTTP (§17/§21-Security): el middleware permission usa hasPermissionTo
 * (sin bypass de super_admin), por lo que un usuario sin el permiso recibe 403 en la ruta.
 */
class RbacTest extends FinanceTestCase
{
    public function test_charge_creation_forbidden_without_permission(): void
    {
        $client = $this->client();
        $user = $this->userWith(['financial.view', 'clients.view', 'clients.create']);

        $this->actingAs($user)
            ->post('/financial/charges', ['client_id' => $client->id, 'amount' => 100, 'concept' => 'X'])
            ->assertForbidden();
    }

    public function test_charge_creation_allowed_with_permission(): void
    {
        $client = $this->client();
        $user = $this->userWith(['financial.charges.create', 'financial.view', 'clients.view', 'clients.create']);

        $this->actingAs($user)
            ->post('/financial/charges', ['client_id' => $client->id, 'amount' => 100, 'concept' => 'Cuota'])
            ->assertRedirect();
    }

    public function test_payment_allocation_forbidden_without_permission(): void
    {
        $client = $this->client();
        $charge = app(ChargeService::class)->createManual($client, 100, 'Cuota');
        $payment = app(PaymentService::class)->create($client, 100, 'Pago');

        $user = $this->userWith(['financial.payments.view', 'financial.view', 'clients.view']);

        $this->actingAs($user)
            ->post('/financial/allocations', [
                'source_movement_id' => $payment->id,
                'charge_movement_id' => $charge->id,
                'amount' => 50,
            ])
            ->assertForbidden();
    }

    public function test_refund_execute_forbidden_without_permission(): void
    {
        $client = $this->client();
        app(PaymentService::class)->create($client, 500, 'Pago');
        $refund = app(RefundService::class)->create($client, 100, RefundReasonCategory::CreditBalance, 'N/C');

        $user = $this->userWith(['financial.refunds.view', 'financial.view', 'clients.view']);

        $this->actingAs($user)
            ->post('/financial/refunds/'.$refund->id.'/execute')
            ->assertForbidden();
    }

    public function test_statement_forbidden_for_unrelated_client_without_view_permission(): void
    {
        $client = $this->client();
        $user = $this->userWith(['financial.view']); // sin clients.view

        $this->actingAs($user)
            ->get('/financial/clients/'.$client->id.'/statement')
            ->assertForbidden();
    }

    public function test_statement_allowed_with_view_permissions(): void
    {
        $client = $this->client();
        $user = $this->userWith(['financial.view', 'clients.view']);

        $this->actingAs($user)
            ->get('/financial/clients/'.$client->id.'/statement')
            ->assertOk();
    }

    public function test_idor_other_clients_statement_forbidden(): void
    {
        $this->client();
        $other = Client::factory()->create(['first_name' => 'Otra', 'last_name' => 'Cuenta']);

        $user = $this->userWith(['financial.view']); // sin clients.view sobre el segundo

        $this->actingAs($user)
            ->get('/financial/clients/'.$other->id.'/statement')
            ->assertForbidden();
    }

    public function test_payment_creation_forbidden_without_permission(): void
    {
        $client = $this->client();
        $user = $this->userWith(['financial.view', 'clients.view', 'clients.create']);

        $this->actingAs($user)
            ->post('/financial/payments', ['client_id' => $client->id, 'amount' => 100, 'concept' => 'Pago'])
            ->assertForbidden();
    }

    public function test_payment_creation_allowed_with_permission(): void
    {
        $client = $this->client();
        $user = $this->userWith(['financial.payments.create', 'financial.view', 'clients.view', 'clients.create']);

        $this->actingAs($user)
            ->post('/financial/payments', ['client_id' => $client->id, 'amount' => 100, 'concept' => 'Pago'])
            ->assertRedirect();
    }

    public function test_credit_creation_forbidden_without_permission(): void
    {
        $client = $this->client();
        $user = $this->userWith(['financial.view', 'clients.view', 'clients.create']);

        $this->actingAs($user)
            ->post('/financial/credits', ['client_id' => $client->id, 'amount' => 100, 'concept' => 'N/C', 'subtype' => 'bonification'])
            ->assertForbidden();
    }

    public function test_credit_creation_allowed_with_permission(): void
    {
        $client = $this->client();
        $user = $this->userWith(['financial.credits.create', 'financial.view', 'clients.view', 'clients.create']);

        $this->actingAs($user)
            ->post('/financial/credits', ['client_id' => $client->id, 'amount' => 100, 'concept' => 'N/C', 'subtype' => 'bonification'])
            ->assertRedirect();
    }

    public function test_debit_creation_forbidden_without_permission(): void
    {
        $client = $this->client();
        $user = $this->userWith(['financial.view', 'clients.view', 'clients.create']);

        $this->actingAs($user)
            ->post('/financial/debits', ['client_id' => $client->id, 'amount' => 100, 'concept' => 'N/D', 'subtype' => 'other'])
            ->assertForbidden();
    }

    public function test_debit_creation_allowed_with_permission(): void
    {
        $client = $this->client();
        $user = $this->userWith(['financial.debits.create', 'financial.view', 'clients.view', 'clients.create']);

        $this->actingAs($user)
            ->post('/financial/debits', ['client_id' => $client->id, 'amount' => 100, 'concept' => 'N/D', 'subtype' => 'other'])
            ->assertRedirect();
    }
}
