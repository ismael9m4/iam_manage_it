<?php

namespace App\Services;

use App\Enums\LabelOutputFormat;
use App\Enums\LabelSizePreset;
use App\Models\Equipment;
use App\Models\Guarantee;
use App\Models\LabelGeneration;
use App\Models\LabelGenerationItem;
use App\Models\User;
use Dompdf\Dompdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\View;
use LogicException;

/**
 * Generación de etiquetas/stickers (#52–#56, #65, D028).
 * Cada solicitud se registra APPEND-ONLY en label_generations (D021); la huella de quién/cuándo
 * queda en requested_by + created_at. La generación física (svg/png/pdf) es idempotente.
 */
class LabelGenerationService
{
    public function __construct(protected QrGraphicService $qr) {}

    /**
     * @param  array<int, int>  $equipmentIds
     * @return array{generation: LabelGeneration, downloads: array<string, string>}
     */
    public function createFromRequest(
        string $kind,
        array $equipmentIds,
        ?int $templateId,
        int $copies,
        string $sizePreset,
        string $outputFormat,
        ?User $user,
        ?Request $request = null,
    ): array {
        $equipment = Equipment::with(['qrIdentity', 'equipmentType', 'ownerClient'])
            ->whereIn('id', $equipmentIds)
            ->get();

        $generation = LabelGeneration::create([
            'template_id' => $templateId,
            'kind' => $kind,
            'requested_by' => $user?->id,
            'criteria' => [
                'equipment_ids' => $equipment->pluck('id')->map(fn ($id) => (int) $id)->all(),
                'copies' => $copies,
                'size_preset' => $sizePreset,
                'output_format' => $outputFormat,
            ],
            'copies' => $copies,
            'size_preset' => $sizePreset,
            'output_format' => $outputFormat,
            'created_at' => now(),
        ]);

        foreach ($equipment as $item) {
            LabelGenerationItem::create([
                'generation_id' => $generation->id,
                'equipment_id' => $item->id,
                'created_at' => now(),
            ]);
        }

        AuditLogger::log(
            'qr_labels.label.created',
            'qr_labels',
            $generation,
            valuesAfter: $generation->getAttributes(),
            request: $request,
        );

        $downloads = [];
        foreach ([LabelOutputFormat::Svg->value, LabelOutputFormat::Png->value, LabelOutputFormat::Pdf->value] as $format) {
            $downloads[$format] = route('qr_labels.download', [$generation->ulid, $format]);
        }

        return ['generation' => $generation, 'downloads' => $downloads];
    }

    /**
     * Respuesta de descarga en el formato pedido. Registra auditoría
     * qr_labels.label.downloaded (SECURITY.md: toda salida de información se audita).
     */
    public function download(LabelGeneration $generation, string $format, ?Request $request = null): Response
    {
        $format = in_array($format, LabelOutputFormat::values(), true) ? $format : 'pdf';

        $payload = $format === 'pdf'
            ? $this->generatePdf($generation)
            : ($format === 'svg' ? $this->generateSvg($generation) : $this->generatePng($generation));

        $mime = match ($format) {
            'svg' => 'image/svg+xml',
            'png' => 'image/png',
            default => 'application/pdf',
        };

        AuditLogger::log(
            'qr_labels.label.downloaded',
            'qr_labels',
            $generation,
            valuesAfter: ['format' => $format, 'equipment_count' => $generation->items()->count()],
            request: $request,
        );

        return response($payload)
            ->header('Content-Type', $mime)
            ->header('Content-Disposition', "attachment; filename=\"labels-{$generation->ulid}.{$format}\"");
    }

    public function generatePdf(LabelGeneration $generation): string
    {
        $items = $generation->items()->with('equipment.qrIdentity', 'equipment.equipmentType', 'equipment.ownerClient')->get();
        $render = View::make('qr_labels.labels_pdf', [
            'generation' => $generation,
            'items' => $items,
            'preset' => LabelSizePreset::from($generation->size_preset),
            'template' => $generation->template,
        ])->render();

        $dompdf = new Dompdf;
        $dompdf->getOptions()->set('isRemoteEnabled', true);
        $dompdf->loadHtml($render);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }

    public function generateSvg(LabelGeneration $generation): string
    {
        $items = $generation->items()->with('equipment.qrIdentity')->get();
        $sections = $items->map(fn ($item) => $this->svgFor($item->equipment, $generation));

        return View::make('qr_labels.labels_svg', [
            'sections' => $sections,
            'generation' => $generation,
        ])->render();
    }

    public function generatePng(LabelGeneration $generation): string
    {
        $svg = $this->generateSvg($generation);
        // PNG compuesto no es trazable por librería pura; usamos svg cuatro veces el tamaño del QR.
        $size = (LabelSizePreset::from($generation->size_preset)?->dimensionsMm()['width'] ?? 70) * 4;

        return $this->pngForItems($generation, $size);
    }

    protected function pngForItems(LabelGeneration $generation, int $size): string
    {
        $items = $generation->items()->with('equipment.qrIdentity')->get();
        $first = $items->first();
        if (! $first?->equipment?->qrIdentity) {
            throw new LogicException('No hay equipos con QR para generar PNG.');
        }

        return $this->qr->png($first->equipment->qrIdentity, $size);
    }

    protected function svgFor(Equipment $equipment, LabelGeneration $generation): string
    {
        if (! $equipment->qrIdentity) {
            return '';
        }

        return $this->qr->svg($equipment->qrIdentity, 160);
    }

    /**
     * Aplica el sticker de garantía sobre la garantía (warranty sticker, #55): guarda la huella
     * sticker_generated_at y registra auditoría; el PDF/salida se resuelve por LabelGenerationService.download.
     */
    public function stampWarrantySticker(Guarantee $guarantee, ?User $user, ?Request $request = null): Guarantee
    {
        $guarantee->update(['sticker_generated_at' => now()]);

        AuditLogger::log(
            'qr_labels.warranty.sticker_generated',
            'qr_labels',
            $guarantee,
            valuesAfter: ['sticker_generated_at' => $guarantee->sticker_generated_at],
            request: $request,
        );

        return $guarantee;
    }
}
