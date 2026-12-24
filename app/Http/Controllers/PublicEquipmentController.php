<?php

namespace App\Http\Controllers;

use App\Models\QrIdentity;
use App\Models\Setting;
use App\Support\Branding;
use Illuminate\Http\Request;

/**
 * Identificación PÚBLICA de un equipo vía QR (SECURITY.md QR / #8).
 * SIN autenticación (cualquiera con el QR puede escanear). Expone ÚNICAMENTE la
 * proyección whitelisted por setting qr.public_fields (nunca DNI/credenciales/IDs internos).
 * 404 deliberado para token inexistente/revocado/anterior o equipo dado de baja (no filtrar
 * existencia). El enlace a la ficha completa SOLO aparece para usuarios autenticados con
 * equipment.view.
 */
class PublicEquipmentController extends Controller
{
    public function show(string $token, Request $request)
    {
        $qr = QrIdentity::where('public_token', $token)->first();

        if (! $qr || $qr->isRevoked() || $qr->equipment->trashed()) {
            abort(404);
        }

        $equipment = $qr->equipment()->with('equipmentType')->first();

        $allowed = (array) Setting::get('qr.public_fields', [
            'internal_code', 'equipment_type', 'brand', 'model', 'organization', 'contact_message',
        ]);

        $projection = [];
        if (in_array('internal_code', $allowed, true)) {
            $projection['Código interno'] = $equipment->internal_code;
        }
        if (in_array('equipment_type', $allowed, true)) {
            $projection['Tipo de equipo'] = $equipment->equipmentType?->name;
        }
        if (in_array('brand', $allowed, true)) {
            $projection['Marca'] = $equipment->brand;
        }
        if (in_array('model', $allowed, true)) {
            $projection['Modelo'] = $equipment->model;
        }

        $canView = $request->user()?->hasPermissionTo('equipment.view') ?? false;

        return view('qr_labels.public', [
            'equipment' => $equipment,
            'projection' => array_filter($projection),
            'branding' => [
                'organization' => in_array('organization', $allowed, true)
                    ? Branding::tradeName() : null,
                'contact' => in_array('contact_message', $allowed, true)
                    ? Branding::qrPublicContact() : null,
            ],
            'canView' => $canView,
        ]);
    }
}
