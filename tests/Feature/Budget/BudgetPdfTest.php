<?php

namespace Tests\Feature\Budget;

use App\Models\Budget;
use App\Models\Organization;
use App\Services\BudgetPdfService;
use App\Support\Branding;

/**
 * POST-F9 UI/Budgets #2.6 — Exportación PDF REAL del presupuesto.
 *
 * Verifica que la descarga es un binario PDF (%PDF), no HTML, y que el documento contiene
 * la información mínima exigida: organización activa, título, número, fecha, destinatario
 * (registrado o texto libre), ítems con cantidad/precio/subtotal y total.
 */
class BudgetPdfTest extends BudgetTestCase
{
    public function test_pdf_is_a_real_pdf_binary_and_not_html(): void
    {
        $user = $this->userWith(['budgets.view']);
        $budget = $this->budgetWithItems();

        $response = $this->actingAs($user)->get(route('budgets.pdf', $budget));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $response->assertHeader('Content-Disposition', 'inline; filename="'.$budget->number.'.pdf"');

        $pdf = $response->getContent();

        $this->assertIsString($pdf);
        $this->assertStringStartsWith('%PDF-', $pdf, 'La descarga debe ser un PDF real.');
        $this->assertStringContainsString('%%EOF', $pdf);
        $this->assertStringNotContainsString('<!DOCTYPE html>', $pdf);
    }

    public function test_pdf_contains_budget_identity_and_totals(): void
    {
        $budget = $this->budgetWithItems();
        $html = view('budgets.pdf', [
            'budget' => $budget->load(['client', 'items']),
            'organization' => Branding::organization(),
            'generatedAt' => now(),
        ])->render();

        $this->assertStringContainsString('Presupuesto', $html);
        $this->assertStringContainsString($budget->number, $html);
        $this->assertStringContainsString('Fecha', $html);
        $this->assertStringContainsString('TOTAL', $html);
        $this->assertStringContainsString('Mano de obra', $html);
    }

    public function test_pdf_shows_active_organization(): void
    {
        $org = Organization::firstOrCreate(
            ['tax_id' => '30-99999999-7'],
            ['name' => 'ACME Servicios SRL', 'trade_name' => 'ACME', 'active' => true],
        );

        Branding::reset();

        $budget = $this->budgetWithItems();
        $html = view('budgets.pdf', [
            'budget' => $budget->load(['client', 'items']),
            'organization' => Branding::organization(),
            'generatedAt' => now(),
        ])->render();

        $this->assertSame($org->id, Branding::organization()?->id);
        $this->assertStringContainsString('ACME Servicios SRL', $html);

        Branding::reset();
    }

    public function test_pdf_uses_free_text_recipient_when_no_client_is_registered(): void
    {
        $user = $this->userWith(['budgets.create', 'budgets.view']);

        $budget = $this->createViaHttp([
            'client_id' => null,
            'client_name' => 'Consignatario Textual',
            'items' => [
                ['kind' => 'labor', 'description' => 'Servicio en sitio', 'quantity' => 3, 'unit_price' => 100],
            ],
        ]);

        $budget->refresh()->load(['client', 'items']);

        $html = view('budgets.pdf', [
            'budget' => $budget,
            'organization' => Branding::organization(),
            'generatedAt' => now(),
        ])->render();

        $this->assertStringContainsString('Consignatario Textual', $html);
        $this->assertStringNotContainsString('Sin cliente', $html);
        $this->assertStringContainsString('300,00', $html, 'Subtotal 3 x 100.');
    }

    public function test_pdf_requires_view_permission(): void
    {
        $budget = $this->budgetWithItems();
        $user = $this->userWith([], 'sin-permisos');

        $this->actingAs($user)->get(route('budgets.pdf', $budget))->assertForbidden();
    }

    public function test_pdf_404s_for_missing_budget(): void
    {
        $user = $this->userWith(['budgets.view']);

        $this->actingAs($user)->get('/budgets/no-existe/pdf')->assertNotFound();
    }

    public function test_service_builds_binary_pdf_directly(): void
    {
        $budget = $this->budgetWithItems();

        $binary = app(BudgetPdfService::class)->render($budget->load(['client', 'items']));

        $this->assertStringStartsWith('%PDF-', $binary);
        $this->assertSame($budget->number.'.pdf', app(BudgetPdfService::class)->filename($budget));
    }

    public function test_show_view_links_to_pdf_export(): void
    {
        $user = $this->userWith(['budgets.view']);
        $budget = $this->budgetWithItems();

        $this->actingAs($user)->get(route('budgets.show', $budget))
            ->assertOk()
            ->assertSee(route('budgets.pdf', $budget), false);
    }

    protected function budgetWithItems(): Budget
    {
        $budget = Budget::factory()->create([
            'issue_date' => now()->toDateString(),
            'subtotal' => 1000,
            'discount_total' => 0,
            'tax_rate' => 21,
            'tax_amount' => 210,
            'total' => 1210,
        ]);

        $budget->items()->create([
            'kind' => 'labor',
            'description' => 'Mano de obra',
            'quantity' => 2,
            'unit_price' => 500,
            'discount_pct' => 0,
            'line_total' => 1000,
        ]);

        return $budget->fresh('items');
    }

    protected function createViaHttp(array $data): Budget
    {
        $user = $this->userWith(['budgets.create']);

        $this->actingAs($user)->post(route('budgets.store'), $this->budgetPayload($data))
            ->assertRedirect();

        return Budget::latest('id')->firstOrFail();
    }
}
