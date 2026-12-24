<?php

namespace Tests\Feature\Budget;

use App\Models\Budget;
use App\Models\Organization;
use App\Models\User;
use App\Services\BudgetPdfService;
use App\Support\Branding;

/**
 * POST-F9 BUDGET: documento con estructura exigida.
 *
 *   PRESUPUESTO | organización activa
 *   ID · Cliente · Fecha · Vencimiento · Condiciones de pago
 *   N° · Descripción · Cantidad · Precio · Total        TOTAL
 *
 * Verifica que la vista web y el PDF muestren EXACTAMENTE esas piezas, que
 * "Equipo" no sea un concepto de línea, y que las condiciones de pago se persistan
 * y respeten la regla de vencimiento.
 */
class BudgetDocumentTest extends BudgetTestCase
{
    private function user(): User
    {
        return $this->userWith(['budgets.view', 'budgets.create', 'budgets.update', 'budgets.delete']);
    }

    private function pdfHtml(string $number): string
    {
        return $this->pdfHtmlFor($this->budgetWithTerms($number));
    }

    private function budgetWithTerms(string $number): Budget
    {
        $client = $this->companyClient('Constructora del Sur SRL');

        $budget = $this->budget([
            'number' => $number,
            'client_id' => $client->id,
            'issue_date' => '2026-10-01',
            'valid_until' => '2026-10-31',
            'payment_terms' => '50% anticipo / 50% contra entrega',
            'currency' => 'ARS',
            'discount_total' => 0,
            'tax_rate' => null,
            'tax_amount' => 0,
        ]);

        $budget->items()->create([
            'kind' => 'labor',
            'description' => 'Mano de obra de reparación',
            'quantity' => 2,
            'unit_price' => 5000,
            'discount_pct' => 0,
            'line_total' => 10000,
        ]);

        $budget->forceFill(['subtotal' => 10000, 'total' => 10000])->save();

        return $budget->fresh('items');
    }

    /** DTO mínimo: forzar el total para que el TOTAL sea determinista. */
    private function itemData(array $overrides = []): array
    {
        return array_merge([
            'kind' => 'labor',
            'description' => 'Mano de obra de reparación',
            'quantity' => 2,
            'unit_price' => 5000,
            'discount_pct' => 0,
        ], $overrides);
    }

    // ---------------------------------------------------------------- web

    public function test_web_document_shows_every_required_field(): void
    {
        $user = $this->user();
        $budget = $this->budgetWithTerms('PRE-000901');

        $response = $this->actingAs($user)->get(route('budgets.show', $budget));

        $response->assertOk();
        $response->assertSee('Presupuesto');
        $response->assertSee('PRE-000901');
        $response->assertSee('Constructora del Sur SRL');
        $response->assertSee('01/10/2026');
        $response->assertSee('31/10/2026');
        $response->assertSee('50% anticipo / 50% contra entrega');
    }

    public function test_web_document_shows_active_organization(): void
    {
        $user = $this->user();
        // El usuario ya pertenece a "Test Org" (organización activa).
        $budget = $this->budgetWithTerms('PRE-000902');

        $this->actingAs($user)->get(route('budgets.show', $budget))
            ->assertOk()
            ->assertSee('Test Org');
    }

    public function test_web_document_uses_exact_item_columns(): void
    {
        $user = $this->user();
        $budget = $this->budgetWithTerms('PRE-000903');

        $response = $this->actingAs($user)->get(route('budgets.show', $budget));
        $response->assertOk();

        foreach (['N°', 'Descripción', 'Cantidad', 'Precio', 'Total'] as $column) {
            $response->assertSee($column);
        }
    }

    public function test_web_document_numbers_lines_and_prints_total(): void
    {
        $user = $this->user();
        $budget = $this->budgetWithTerms('PRE-000904');

        $this->actingAs($user)->get(route('budgets.show', $budget))
            ->assertOk()
            ->assertSeeInOrder(['1', 'Mano de obra de reparación', '10.000,00']);
    }

    public function test_web_document_renders_freetext_recipient(): void
    {
        $user = $this->user();
        $budget = $this->budget([
            'client_id' => null,
            'client_name' => 'Sr. Juan Pérez (sin registro)',
            'payment_terms' => 'Contado',
        ])->load('items');

        $this->actingAs($user)->get(route('budgets.show', $budget))
            ->assertOk()
            ->assertSee('Sr. Juan Pérez (sin registro)');
    }

    public function test_web_document_does_not_leak_laboratory_or_internal_status_fields(): void
    {
        $user = $this->user();
        $budget = $this->budgetWithTerms('PRE-000905');

        $html = $this->actingAs($user)->get(route('budgets.show', $budget))->getContent();

        // "Ingreso de laboratorio" fue eliminado del documento (#2.4).
        $this->assertStringNotContainsString('Ingreso de laboratorio', $html);
        $this->assertStringNotContainsString('laboratory_entry', $html);
    }

    public function test_equipment_is_never_a_line_concept_column(): void
    {
        $user = $this->user();
        $equipment = $this->equipment();
        $budget = $this->createBudgetViaHttp($user, $this->budgetPayload([
            'payment_terms' => 'Contado',
            'items' => [$this->itemData(['description' => 'Cambio de módulo', 'equipment_id' => $equipment->id])],
        ]));

        $html = $this->actingAs($user)->get(route('budgets.show', $budget))->getContent();

        // A.5: el concepto visible de una línea es el Ítem genérico. La
        // asociación técnica heredada se conserva en la base, pero el documento
        // (ni la web ni el PDF) la presenta como concepto del presupuesto.
        $this->assertStringNotContainsString('>Equipo<', $html);
        $this->assertStringNotContainsString('Equipo:', $html);
        $this->assertStringNotContainsString($equipment->internal_code, $html);
        $this->assertStringContainsString('Cambio de módulo', $html);

        // Laassociation sí persiste en la base (trazabilidad, sin mostrarse).
        $this->assertSame($equipment->id, $budget->fresh()->items->first()->equipment_id);
    }

    public function test_pdf_never_shows_the_equipment_reference_of_a_line(): void
    {
        $user = $this->user();
        $equipment = $this->equipment();
        $budget = $this->createBudgetViaHttp($user, $this->budgetPayload([
            'payment_terms' => 'Contado',
            'items' => [$this->itemData(['description' => 'Cambio de módulo', 'equipment_id' => $equipment->id])],
        ]));

        $pdfHtml = $this->pdfHtmlFor($budget->fresh());

        $this->assertStringNotContainsString('Equipo:', $pdfHtml);
        $this->assertStringNotContainsString($equipment->internal_code, $pdfHtml);
        $this->assertStringContainsString('Cambio de módulo', $pdfHtml);
    }

    // ---------------------------------------------------------------- PDF

    public function test_pdf_is_a_real_document_with_the_exact_structure(): void
    {
        $user = $this->user();
        $budget = $this->budgetWithTerms('PRE-000906');

        $response = $this->actingAs($user)->get(route('budgets.pdf', $budget));

        $response->assertOk();
        $this->assertStringStartsWith('%PDF', (string) $response->getContent());

        $html = $this->pdfHtmlFor($budget);

        // Título y datos exigidos, presentes en el PDF.
        $this->assertStringContainsString('PRESUPUESTO', $html);
        $this->assertStringContainsString('PRE-000906', $html);
        $this->assertStringContainsString('Constructora del Sur SRL', $html);
        $this->assertStringContainsString('01/10/2026', $html);
        $this->assertStringContainsString('31/10/2026', $html);
        $this->assertStringContainsString('50% anticipo / 50% contra entrega', $html);
        $this->assertStringContainsString('Test Org', $html);
    }

    public function test_pdf_uses_exact_item_columns(): void
    {
        $user = $this->user();
        $budget = $this->budgetWithTerms('PRE-000907');

        $html = $this->pdfHtmlFor($budget);

        foreach (['Descripción', 'Cantidad', 'Precio', 'Total'] as $column) {
            $this->assertStringContainsString($column, $html);
        }
        $this->assertStringContainsString('Mano de obra de reparación', $html);
    }

    public function test_pdf_never_lists_equipment_as_a_line_concept(): void
    {
        $user = $this->user();
        $equipment = $this->equipment();
        $budget = $this->createBudgetViaHttp($user, $this->budgetPayload([
            'items' => [$this->itemData(['description' => 'Cambio de módulo', 'equipment_id' => $equipment->id])],
        ]));

        $html = $this->pdfHtmlFor($budget);

        $this->assertStringContainsString('Cambio de módulo', $html);
        $this->assertStringNotContainsString('>Equipo<', $html);
    }

    public function test_pdf_falls_back_safely_without_active_organization(): void
    {
        $user = $this->user();
        Organization::query()->update(['active' => false]);
        // Branding memoiza la organización activa; sin reset seguiría devolviendo la anterior.
        Branding::reset();
        $this->assertNull(Branding::organization());

        $budget = $this->budgetWithTerms('PRE-000908');

        $this->actingAs($user)->get(route('budgets.pdf', $budget))->assertOk();
        $this->assertStringContainsString(config('app.name'), $this->pdfHtmlFor($budget));
    }

    public function test_pdf_omits_laboratory_entry(): void
    {
        $user = $this->user();
        $budget = $this->budgetWithTerms('PRE-000909');

        $html = $this->pdfHtmlFor($budget);

        $this->assertStringNotContainsString('Ingreso de laboratorio', $html);
        $this->assertStringNotContainsString('laboratory', $html);
    }

    public function test_pdf_with_long_description_does_not_break_markup(): void
    {
        $user = $this->user();
        // Descripción al límite de la regla (500) pero con palabras muy largas:
        // ejercita el wrap de columna sin que Dompdf corte el resto de la tabla.
        $long = str_repeat('ReparacionDeFuenteDeAlimentacionConRepuestoOriginal ', 15);
        $budget = $this->createBudgetViaHttp($user, $this->budgetPayload([
            'items' => [$this->itemData(['description' => substr($long, 0, 500)])],
        ]));

        $response = $this->actingAs($user)->get(route('budgets.pdf', $budget));

        $response->assertOk();
        $this->assertStringStartsWith('%PDF', (string) $response->getContent());
    }

    public function test_pdf_with_many_lines_still_renders(): void
    {
        $user = $this->user();
        $items = [];
        for ($i = 1; $i <= 45; $i++) {
            $items[] = $this->itemData(['description' => "Línea de trabajo {$i}"]);
        }
        $budget = $this->createBudgetViaHttp($user, $this->budgetPayload(['items' => $items]));

        $this->actingAs($user)->get(route('budgets.pdf', $budget))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    // ------------------------------------------------------- payment terms

    public function test_payment_terms_are_persisted_on_create(): void
    {
        $budget = $this->createBudgetViaHttp($this->user(), $this->budgetPayload([
            'payment_terms' => 'Transferencia bancaria a 30 días',
        ]));

        $this->assertSame('Transferencia bancaria a 30 días', $budget->payment_terms);
    }

    public function test_payment_terms_are_persisted_on_update(): void
    {
        $user = $this->user();
        $budget = $this->createBudgetViaHttp($user, $this->budgetPayload(['payment_terms' => 'Contado']));

        $this->actingAs($user)->put(route('budgets.update', $budget), [
            'payment_terms' => '50% anticipo / 50% contra entrega',
        ])->assertRedirect();

        $this->assertSame('50% anticipo / 50% contra entrega', $budget->refresh()->payment_terms);
    }

    public function test_payment_terms_are_optional(): void
    {
        $budget = $this->createBudgetViaHttp($this->user(), $this->budgetPayload());

        $this->assertNull($budget->payment_terms);

        $this->actingAs($this->user())->get(route('budgets.show', $budget))
            ->assertOk()
            ->assertSee('Condiciones de pago');
    }

    public function test_payment_terms_reject_more_than_500_characters(): void
    {
        $this->actingAs($this->user())
            ->post(route('budgets.store'), $this->budgetPayload(['payment_terms' => str_repeat('a', 501)]))
            ->assertSessionHasErrors('payment_terms');
    }

    public function test_expiration_cannot_precede_issue_date(): void
    {
        $this->actingAs($this->user())
            ->post(route('budgets.store'), $this->budgetPayload([
                'issue_date' => '2026-10-10',
                'valid_until' => '2026-10-01',
            ]))
            ->assertSessionHasErrors('valid_until');
    }

    public function test_expiration_equal_to_issue_date_is_valid(): void
    {
        $this->actingAs($this->user())
            ->post(route('budgets.store'), $this->budgetPayload([
                'issue_date' => '2026-10-10',
                'valid_until' => '2026-10-10',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Budget::count());
    }

    public function test_form_exposes_payment_terms_field(): void
    {
        $user = $this->user();

        $this->actingAs($user)->get(route('budgets.create'))
            ->assertOk()
            ->assertSee('Condiciones de pago')
            ->assertSee('name="payment_terms"', false)
            ->assertSee('Vencimiento');
    }

    public function test_edit_form_shows_stored_payment_terms(): void
    {
        $user = $this->user();
        $budget = $this->createBudgetViaHttp($user, $this->budgetPayload([
            'payment_terms' => 'Contado al retirar el equipo',
        ]));

        $this->actingAs($user)->get(route('budgets.edit', $budget))
            ->assertOk()
            ->assertSee('Contado al retirar el equipo');
    }

    /**
     * Re-renderiza la plantilla del PDF para poder afirmar sobre su marcado
     * (Dompdf devuelve binario; el marcado es lo que define la estructura).
     */
    private function pdfHtmlFor(Budget $budget): string
    {
        $service = new BudgetPdfService;

        return $service->html($budget);
    }
}
