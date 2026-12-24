<?php

namespace App\Http\Controllers;

use App\Enums\LabelKind;
use App\Models\LabelTemplate;
use App\Services\LabelTemplateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Plantillas de etiquetas (#53): CRUD con permisos qr_labels.create/update.
 */
class LabelTemplateController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', LabelTemplate::class);

        return view('qr_labels.templates_index', [
            'templates' => LabelTemplate::orderBy('kind')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', LabelTemplate::class);

        return view('qr_labels.templates_form', [
            'template' => new LabelTemplate,
            'kinds' => LabelKind::cases(),
        ]);
    }

    public function store(Request $request, LabelTemplateService $service): RedirectResponse
    {
        $this->authorize('create', LabelTemplate::class);

        $data = $request->validate(LabelTemplateService::rules($request->input('kind', '')));

        $service->store($data, $request->user(), $request);

        return redirect()->route('qr_labels.templates.index')
            ->with('success', 'Plantilla creada correctamente.');
    }

    public function edit(LabelTemplate $template): View
    {
        $this->authorize('update', $template);

        return view('qr_labels.templates_form', [
            'template' => $template,
            'kinds' => LabelKind::cases(),
        ]);
    }

    public function update(Request $request, LabelTemplate $template, LabelTemplateService $service): RedirectResponse
    {
        $this->authorize('update', $template);

        $data = $request->validate(LabelTemplateService::rules($template->kind));

        $service->update($template, $data, $request->user(), $request);

        return redirect()->route('qr_labels.templates.index')
            ->with('success', 'Plantilla actualizada correctamente.');
    }
}
