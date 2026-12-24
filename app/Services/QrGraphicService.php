<?php

namespace App\Services;

use App\Models\QrIdentity;
use App\Models\Setting;
use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Dompdf\Dompdf;
use Illuminate\Support\Facades\View;

/**
 * Generación GRÁFICA de códigos QR (D028): SVG, PNG, PDF y data-URI.
 * NO toca el ciclo de vida del identity (rotación/revocación vive en QrIdentity/EquipmentQrService).
 * El contenido a codificar es configurable (setting qr.url_template, default url('/e/{token}')).
 */
class QrGraphicService
{
    public function contentFor(QrIdentity $identity): string
    {
        $urlTemplate = (string) Setting::get('qr.url_template', '');

        if ($urlTemplate !== '' && str_contains($urlTemplate, '{token}')) {
            return str_replace('{token}', $identity->public_token, $urlTemplate);
        }

        return url('/e/'.$identity->public_token);
    }

    public function svg(QrIdentity $identity, int $size = 300): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle($size, 4),
            new SvgImageBackEnd
        );

        return (new Writer($renderer))->writeString($this->contentFor($identity));
    }

    public function png(QrIdentity $identity, int $size = 300): string
    {
        $renderer = new GDLibRenderer($size, 4, 'png');

        return (new Writer($renderer))->writeString($this->contentFor($identity));
    }

    public function dataUri(QrIdentity $identity, int $size = 300): string
    {
        return 'data:image/png;base64,'.base64_encode($this->png($identity, $size));
    }

    public function pdf(QrIdentity $identity, int $size = 300, ?string $caption = null): string
    {
        // Dompdf no renderiza SVG embebido de forma fiable; se incrusta PNG (data URI).
        $html = View::make('qr_labels.qr_pdf', [
            'png' => $this->dataUri($identity, $size),
            'caption' => $caption,
        ])->render();

        $dompdf = new Dompdf;
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }
}
