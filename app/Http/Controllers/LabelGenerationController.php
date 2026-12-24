<?php

namespace App\Http\Controllers;

use App\Enums\LabelKind;
use App\Enums\LabelOutputFormat;
use App\Enums\LabelSizePreset;
use App\Models\Equipment;
use App\Models\LabelGeneration;
use App\Models\LabelTemplate;
use App\Services\LabelGenerationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Generación de etiquetas/stickers (#52–#56, #65). Permisos qr_labels.create.
 */
class LabelGenerationController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', LabelGeneration::class);

        $generations = LabelGeneration::query()
            ->with('requester', 'template', 'items')
            ->latest('created_at')
            ->paginate(20);

        return view('qr_labels.index', ['generations' => $generations]);
    }

    public function create(): View
    {
        $this->authorize('create', LabelGeneration::class);

        return view('qr_labels.create', [
            'kinds' => LabelKind::cases(),
            'presets' => LabelSizePreset::cases(),
            'formats' => LabelOutputFormat::cases(),
            'templates' => LabelTemplate::where('active', true)->get(),
            'equipment' => Equipment::query()->with('equipmentType')->orderBy('internal_code')->get(),
        ]);
    }

    public function store(Request $request, LabelGenerationService $service): RedirectResponse
    {
        $this->authorize('create', LabelGeneration::class);

        $data = $request->validate([
            'kind' => ['required', 'in:'.implode(',', LabelKind::values())],
            'equipment_ids' => ['required', 'array', 'min:1'],
            'equipment_ids.*' => ['integer', 'exists:equipment,id'],
            'template_id' => ['nullable', 'integer', 'exists:label_templates,id'],
            'copies' => ['required', 'integer', 'min:1', 'max:99'],
            'size_preset' => ['required', 'in:'.implode(',', LabelSizePreset::values())],
            'output_format' => ['required', 'in:'.implode(',', LabelOutputFormat::values())],
        ]);

        $result = $service->createFromRequest(
            $data['kind'],
            array_map('intval', $data['equipment_ids']),
            $data['template_id'] ?? null,
            $data['copies'],
            $data['size_preset'],
            $data['output_format'],
            $request->user(),
            $request,
        );

        $default = $result['downloads'][$data['output_format']] ?? $result['downloads']['pdf'];

        return redirect($default)->with('success', 'Etiquetas generadas correctamente.');
    }

    /**
     * Descarga del archivo generado (pdf|svg|png) con auditoría label.downloaded (sec. 6).
     */
    public function download(Request $request, LabelGeneration $generation, string $format, LabelGenerationService $service)
    {
        $this->authorize('view', $generation);

        return $service->download($generation, $format, $request);
    }

    public function show(Request $request, LabelGeneration $generation): View
    {
        $this->authorize('view', $generation);

        $generation->load(['requester', 'template', 'items.equipment.qrIdentity', 'items.service']);

        return view('qr_labels.show', ['generation' => $generation]);
    }
}
