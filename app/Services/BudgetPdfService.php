<?php

namespace App\Services;

use App\Models\Budget;
use App\Support\Branding;
use Dompdf\Dompdf;

/**
 * Exportación PDF del presupuesto (POST-F9 UI/Budgets #2.6).
 *
 * Reutiliza la infraestructura PDF del proyecto (Dompdf, misma familia que
 * ReportExporter / LabelGenerationService / SurveyCertificateService). No se agrega
 * ninguna librería nueva.
 *
 * Contenido mínimo exigido: organización activa, título "Presupuesto", número generado,
 * fecha, destinatario (cliente seleccionado o texto libre), ítems con cantidad, precio
 * unitario, moneda y subtotal por ítem, y total. Es un PDF real (binario %PDF), no HTML.
 *
 * El presupuesto es histórico e inmutable (#27/#29): el PDF es una VISTA de los valores
 * congelados, no los recalcula.
 */
class BudgetPdfService
{
    /**
     * @return string binario PDF
     */
    public function render(Budget $budget): string
    {
        $dompdf = new Dompdf;
        $dompdf->getOptions()->set('isRemoteEnabled', false);
        $dompdf->loadHtml($this->html($budget), 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }

    /**
     * HTML fuente del PDF.
     *
     * Se expone por separado de render() para poder verificar la ESTRUCTURA del
     * documento (columnas exactas, datos exigidos) sin depender de parsear el
     * binario PDF. Es la misma vista que consume render(): una sola fuente de verdad.
     */
    public function html(Budget $budget): string
    {
        return view('budgets.pdf', [
            // `items.equipment` ya no se imprime: el concepto visible es el ítem genérico.
            'budget' => $budget->loadMissing(['client', 'items']),
            // Organización activa: mecanismo existente Support\Branding (single-active).
            'organization' => Branding::organization(),
            'generatedAt' => now(),
        ])->render();
    }

    /**
     * Nombre de archivo sugerido: PRE-XXXXXXXX.pdf
     */
    public function filename(Budget $budget): string
    {
        return $budget->number.'.pdf';
    }
}
