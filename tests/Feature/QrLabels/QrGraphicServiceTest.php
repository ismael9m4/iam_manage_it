<?php

namespace Tests\Feature\QrLabels;

use App\Models\Setting;
use App\Services\QrGraphicService;

/**
 * Generación gráfica de QR (D028): SVG, PNG, PDF y data-URI.
 * Verifica que las tres salidas usadas por LabelGenerationService funcionan con bacon/dompdf.
 */
class QrGraphicServiceTest extends QrLabelsTestCase
{
    public function test_svg_contains_svg_root_with_content(): void
    {
        $equipment = $this->equipment();
        $svg = app(QrGraphicService::class)->svg($equipment->qrIdentity, 200);

        $this->assertStringContainsString('<svg', $svg);
        $this->assertStringContainsString('</svg>', $svg);
        $this->assertStringNotContainsString($equipment->internal_code, $svg);
    }

    public function test_png_is_valid_png_binary(): void
    {
        $equipment = $this->equipment();
        $png = app(QrGraphicService::class)->png($equipment->qrIdentity, 200);

        $this->assertStringStartsWith("\x89PNG", $png);
        $this->assertStringContainsString('PNG', substr($png, 1, 20));
    }

    public function test_data_uri_is_base64_png(): void
    {
        $equipment = $this->equipment();
        $uri = app(QrGraphicService::class)->dataUri($equipment->qrIdentity, 200);

        $this->assertStringStartsWith('data:image/png;base64,', $uri);
    }

    public function test_pdf_is_valid_pdf_binary(): void
    {
        $equipment = $this->equipment();
        $pdf = app(QrGraphicService::class)->pdf($equipment->qrIdentity, 200, 'Prueba');

        $this->assertStringStartsWith('%PDF', $pdf);
    }

    public function test_content_respects_url_template_setting(): void
    {
        Setting::set('qr.url_template', 'https://qr.example.com/{token}');
        $equipment = $this->equipment();

        $content = app(QrGraphicService::class)->contentFor($equipment->qrIdentity);

        $this->assertSame('https://qr.example.com/'.$equipment->qrIdentity->public_token, $content);
        $this->assertStringContainsString('<svg', app(QrGraphicService::class)->svg($equipment->qrIdentity, 100));
    }
}
