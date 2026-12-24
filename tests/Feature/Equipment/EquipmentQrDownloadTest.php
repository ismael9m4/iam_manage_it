<?php

namespace Tests\Feature\Equipment;

use App\Models\Equipment;
use App\Models\EquipmentHistory;
use App\Services\EquipmentQrService;
use App\Services\EquipmentService;
use App\Services\QrGraphicService;

/**
 * POST-F9 QR: descarga del PNG del QR que ya se muestra en la ficha del equipo.
 *
 * Contrato verificado:
 *  - la descarga NO crea un QR distinto: mismo public_token, sin rotación;
 *  - es lectura pura: no escribe equipment_history ni altera rotated_at/updated_at;
 *  - el contenido de la imagen corresponde exactamente al QR visible (misma
 *    QrIdentity + mismo QrGraphicService::contentFor);
 *  - requiere autenticación y equipment.view (nunca público).
 */
class EquipmentQrDownloadTest extends EquipmentTestCase
{
    public function test_guest_is_redirected_to_login(): void
    {
        $equipment = $this->equipment();

        $this->get(route('equipment.qr.download', $equipment))
            ->assertRedirect(route('login'));
    }

    public function test_user_without_permission_is_forbidden(): void
    {
        $equipment = $this->equipment();
        $user = $this->userWith([], 'sin-permisos');

        $this->actingAs($user)->get(route('equipment.qr.download', $equipment))
            ->assertForbidden();
    }

    public function test_returns_png_with_attachment_filename(): void
    {
        $equipment = $this->equipment();

        $response = $this->actingAs($this->userWith(['equipment.view']))->get(route('equipment.qr.download', $equipment));

        $response->assertOk();
        $this->assertSame('image/png', $response->headers->get('Content-Type'));

        $content = (string) $response->getContent();

        // Firma binaria real de PNG (no HTML ni un SVG renombrado).
        $this->assertSame("\x89PNG\r\n\x1a\n", substr($content, 0, 8));
        $this->assertIsArray(@getimagesizefromstring($content), 'El cuerpo debe ser una imagen PNG decodificable.');

        $this->assertStringContainsString(
            'attachment; filename="equipo-'.$equipment->internal_code.'-QR.png"',
            (string) $response->headers->get('Content-Disposition')
        );
    }

    public function test_equipment_without_identity_is_not_given_one_by_the_download(): void
    {
        $equipment = $this->equipment();
        $user = $this->userWith(['equipment.view']);

        // Estado anómalo: identidad eliminada a mano (o equipo creado sin QR).
        $equipment->qrIdentity()->delete();
        $this->assertNull($equipment->fresh()->qrIdentity);
        $historyBefore = EquipmentHistory::where('equipment_id', $equipment->id)->count();

        $this->actingAs($user)->get(route('equipment.qr.download', $equipment))
            ->assertStatus(409)
            ->assertJsonPath('message', 'El equipo no tiene una identidad QR vigente.');

        // La descarga no debe crear la identidad como efecto secundario.
        $this->assertNull($equipment->fresh()->qrIdentity);
        $this->assertSame($historyBefore, EquipmentHistory::where('equipment_id', $equipment->id)->count());
    }

    public function test_download_does_not_rotate_or_mutate_identity(): void
    {
        $equipment = $this->equipment();
        $identity = $equipment->qrIdentity;
        $token = $identity->public_token;
        $rotatedAt = $identity->rotated_at;
        $updatedAt = $identity->updated_at;

        $this->actingAs($this->userWith(['equipment.view']))->get(route('equipment.qr.download', $equipment))->assertOk();

        $identity->refresh();

        $this->assertSame($token, $identity->public_token, 'La descarga no debe rotar el token.');
        $this->assertNull($identity->previous_token, 'La descarga no debe cerrar el token previo.');
        $this->assertEquals($rotatedAt, $identity->rotated_at);
        $this->assertEquals($updatedAt, $identity->updated_at, 'La descarga no debe tocar updated_at.');
    }

    public function test_download_writes_no_equipment_history(): void
    {
        $equipment = $this->equipment();
        // El alta del equipo ya deja su propio evento; la descarga no debe añadir ninguno.
        $before = EquipmentHistory::where('equipment_id', $equipment->id)->count();

        $this->actingAs($this->userWith(['equipment.view']))->get(route('equipment.qr.download', $equipment))->assertOk();

        $this->assertSame($before, EquipmentHistory::where('equipment_id', $equipment->id)->count());
    }

    public function test_png_content_matches_the_qr_shown_on_screen(): void
    {
        $equipment = $this->equipment();

        $response = $this->actingAs($this->userWith(['equipment.view']))
            ->get(route('equipment.qr.download', ['equipment' => $equipment, 'size' => 300]));

        $expected = app(QrGraphicService::class)->png($equipment->qrIdentity, 300);

        $this->assertSame($expected, $response->getContent());
        $this->assertSame(300, getimagesizefromstring($expected)[0], 'El PNG respeta el tamaño solicitado.');
    }

    public function test_each_equipment_downloads_its_own_qr(): void
    {
        $first = $this->equipment();
        $second = $this->equipment();
        $user = $this->userWith(['equipment.view']);

        $a = $this->actingAs($user)->get(route('equipment.qr.download', $first))->getContent();
        $b = $this->actingAs($user)->get(route('equipment.qr.download', $second))->getContent();

        $this->assertNotSame($a, $b, 'Cada equipo debe tener un QR distinto.');
    }

    public function test_filenames_are_derived_from_internal_code(): void
    {
        $equipment = $this->equipment();

        $response = $this->actingAs($this->userWith(['equipment.view']))->get(route('equipment.qr.download', $equipment));

        $disposition = (string) $response->headers->get('Content-Disposition');
        $this->assertStringContainsString($equipment->internal_code, $disposition);
        $this->assertStringNotContainsString($equipment->qrIdentity->public_token, $disposition);
    }

    public function test_size_is_clamped_to_a_safe_range(): void
    {
        $equipment = $this->equipment();
        $user = $this->userWith(['equipment.view']);

        // Tamaño enorme vía query string: se acota, no se explota el servidor.
        $huge = $this->actingAs($user)->get(route('equipment.qr.download', ['equipment' => $equipment, 'size' => 99999]));
        $huge->assertOk();
        $this->assertSame(2048, getimagesizefromstring($huge->getContent())[0]);

        // Tamaño inválido: se normaliza al mínimo y la descarga sigue funcionando.
        $tiny = $this->actingAs($user)->get(route('equipment.qr.download', ['equipment' => $equipment, 'size' => 1]));
        $tiny->assertOk();
        $this->assertSame(128, getimagesizefromstring($tiny->getContent())[0]);
    }

    public function test_rotated_token_is_the_one_downloaded(): void
    {
        $equipment = $this->equipment();
        $original = $equipment->qrIdentity->public_token;

        app(EquipmentQrService::class)->rotate($equipment);

        $this->assertNotSame($original, $equipment->qrIdentity->refresh()->public_token);

        $expected = app(QrGraphicService::class)->png($equipment->qrIdentity, 600);
        $response = $this->actingAs($this->userWith(['equipment.view']))->get(route('equipment.qr.download', $equipment));

        $this->assertSame($expected, $response->getContent(), 'La descarga sigue el token vigente, no el anterior.');
    }

    public function test_show_view_offers_the_download_action(): void
    {
        $equipment = $this->equipment();

        $this->actingAs($this->userWith(['equipment.view']))
            ->get(route('equipment.show', $equipment))
            ->assertOk()
            ->assertSee(route('equipment.qr.download', $equipment), false)
            ->assertSee('Descargar QR');
    }

    /**
     * Regresión del RouteNotFoundException reportado sobre equipment.qr.download:
     * la ruta debe estar registrada y ser alcanzable por el flujo real
     * crear -> ficha -> descarga, no sólo por una aserción de nombre.
     */
    public function test_download_route_is_registered_and_resolves(): void
    {
        $equipment = $this->equipment();

        // La ruta está registrada con binding explícito {equipment:ulid}: debe
        // producir la URL real (no una excepción RouteNotFoundException).
        $this->assertSame(
            url('/equipment/'.$equipment->ulid.'/qr/download'),
            route('equipment.qr.download', $equipment)
        );
    }

    public function test_full_create_show_download_flow_has_no_route_error(): void
    {
        $user = $this->userWith(['equipment.create', 'equipment.view']);
        $serial = 'SMOKE-QR-'.strtoupper(bin2hex(random_bytes(3)));

        $this->actingAs($user)->post(route('equipment.store'), [
            'equipment_type_id' => $this->equipmentType()->id,
            'serial_number' => $serial,
            'brand' => 'FlowBrand',
            'model' => 'FlowModel',
            'location_description' => 'Deposito',
        ])->assertRedirect();

        $equipment = Equipment::where('serial_number', $serial)->firstOrFail();

        $this->actingAs($user)
            ->get(route('equipment.show', $equipment))
            ->assertOk()
            ->assertSee(route('equipment.qr.download', $equipment), false);

        $this->actingAs($user)
            ->get(route('equipment.qr.download', $equipment))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
    }

    public function test_missing_equipment_returns_404_instead_of_server_error(): void
    {
        $this->actingAs($this->userWith(['equipment.view']))
            ->get('/equipment/01HZ0000000000000000000/qr/download')
            ->assertNotFound();
    }

    private function equipment(): Equipment
    {
        return app(EquipmentService::class)->create($this->equipmentType(), ['brand' => 'HP']);
    }
}
