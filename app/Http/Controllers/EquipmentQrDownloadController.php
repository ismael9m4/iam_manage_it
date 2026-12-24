<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Services\QrGraphicService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Descarga del QR de un equipo (POST-F9 QR).
 *
 * El QR que se muestra en `equipment.show` lo produce QrGraphicService, que codifica
 * exactamente el contenido vigente de la QrIdentity del equipo
 * (QrGraphicService::contentFor → setting qr.url_template o url('/e/{token}')).
 * Esta descarga reutiliza ese MISMO contenido, por lo que la imagen descargada
 * corresponde exactamente al QR visible en pantalla.
 *
 * Es una operación de LECTURA pura:
 *  - misma QrIdentity (mismo public_token, sin rotación);
 *  - no muta token, estado, historial ni rotated_at;
 *  - no crea identidades: NO se usa EquipmentQrService::ensure() ni rotate();
 *  - no se agrega auditoría: el dominio actual no auditaba la visualización del QR,
 *    sólo su rotación/revocación, que quedan intactas.
 *
 * Autorización: misma que `equipment.show` (middleware permission:equipment.view +
 * EquipmentPolicy::view). Nunca endpoint público.
 */
class EquipmentQrDownloadController extends Controller
{
    public function __invoke(Request $request, Equipment $equipment, QrGraphicService $graphics): Response|JsonResponse
    {
        $this->authorize('view', $equipment);

        // Identidad vigente. `qrIdentity` es hasOne: si el equipo no tiene QR, la
        // descarga responde 409 en vez de generarlo, para que descargar nunca
        // escriba en el dominio.
        $identity = $equipment->qrIdentity()->first();

        if (! $identity) {
            return response()->json([
                'message' => 'El equipo no tiene una identidad QR vigente.',
            ], 409);
        }

        $png = $graphics->png($identity, $this->size($request));

        return response($png, 200, [
            'Content-Type' => 'image/png',
            'Content-Length' => (string) strlen($png),
            'Content-Disposition' => 'attachment; filename="'.$this->filename($equipment).'"',
            // Sin caché: evita que un intermediary sirva el QR de otro equipo.
            'Cache-Control' => 'no-store, private',
        ]);
    }

    /**
     * Tamaño acotado para no permitir PNG arbitrariamente grandes vía query string.
     * El valor por defecto replica el tamaño de presentación en la ficha.
     */
    private function size(Request $request): int
    {
        $size = $request->integer('size', 600);

        return (int) max(128, min(2048, $size));
    }

    /**
     * Nombre del archivo a partir del identificador real del equipo. El token QR
     * viaja DENTRO de la imagen, nunca en el nombre del archivo.
     */
    private function filename(Equipment $equipment): string
    {
        $code = preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) $equipment->internal_code);

        return 'equipo-'.trim((string) $code, '-').'-QR.png';
    }
}
