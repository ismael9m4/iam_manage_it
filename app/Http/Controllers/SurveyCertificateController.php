<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\EquipmentType;
use App\Models\LabelGeneration;
use App\Services\SurveyCertificateService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Certificado de relevamiento de instalación (#62, #34).
 * GET  form    → formulario de selección de alcance.
 * POST generate → binario PDF vía SurveCertificateService (Dompdf A4).
 * Accesos: qr_labels.view (ver) y qr_labels.create (generar).
 */
class SurveyCertificateController extends Controller
{
    public function form(): View
    {
        $this->authorize('create', LabelGeneration::class);

        return view('qr_labels.certificate_form', [
            'types' => EquipmentType::active()->orderBy('name')->get(),
            'clients' => Client::orderBy('company_name')->orderBy('first_name')->get(),
        ]);
    }

    public function generate(Request $request, SurveyCertificateService $service): Response
    {
        $this->authorize('create', LabelGeneration::class);

        $data = $request->validate([
            'scope' => ['required', 'in:equipment,collection,client,all'],
            'equipment_id' => ['nullable', 'integer', 'exists:equipment,id'],
            'type_id' => ['nullable', 'integer', 'exists:equipment_types,id'],
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
        ]);

        $result = $service->generate(
            $data['scope'],
            $data['equipment_id'] ?? null,
            $data['type_id'] ?? null,
            $data['client_id'] ?? null,
        );

        return response($result['pdf'])
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'attachment; filename="certificado-relevamiento-'.now()->format('Ymd-His').'.pdf"');
    }
}
