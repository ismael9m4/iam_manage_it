<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLaboratoryCredentialRequest;
use App\Http\Requests\UpdateLaboratoryCredentialRequest;
use App\Models\Equipment;
use App\Models\LaboratoryCredential;
use App\Services\LaboratoryCredentialService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LaboratoryCredentialController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', LaboratoryCredential::class);

        $credentials = LaboratoryCredential::query()
            ->with('equipment')
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('laboratory.credentials.index', compact('credentials'));
    }

    public function create(): View
    {
        $this->authorize('create', LaboratoryCredential::class);

        return view('laboratory.credentials.create', [
            'equipment' => Equipment::with('ownerClient')->latest()->get(),
        ]);
    }

    public function store(StoreLaboratoryCredentialRequest $request, LaboratoryCredentialService $service): RedirectResponse
    {
        $credential = $service->create($request->validated(), $request->user());

        return redirect()->route('laboratory.credentials.show', $credential)
            ->with('success', 'Credencial registrada (cifrada en reposo).');
    }

    public function show(LaboratoryCredential $credential): View
    {
        $this->authorize('view', $credential);

        $credential->load('equipment');

        return view('laboratory.credentials.show', compact('credential'));
    }

    public function edit(LaboratoryCredential $credential): View
    {
        $this->authorize('update', $credential);

        return view('laboratory.credentials.edit', compact('credential'));
    }

    public function update(UpdateLaboratoryCredentialRequest $request, LaboratoryCredential $credential, LaboratoryCredentialService $service): RedirectResponse
    {
        $service->update($credential, $request->validated(), $request->user());

        return redirect()->route('laboratory.credentials.show', $credential)->with('success', 'Credencial actualizada.');
    }

    public function destroy(Request $request, LaboratoryCredential $credential): RedirectResponse
    {
        $this->authorize('delete', $credential);

        $credential->delete();

        return redirect()->route('laboratory.credentials.index')->with('success', 'Credencial eliminada.');
    }

    /**
     * Revelación: devuelve la credencial descifrada (cifrado en reposo con cast encrypted).
     * El permiso laboratory.credentials.reveal lo exige la policy; la consulta se audita.
     */
    public function reveal(Request $request, LaboratoryCredential $credential, LaboratoryCredentialService $service): View
    {
        $this->authorize('reveal', $credential);

        $credential = $service->reveal($credential, $request->user());

        return view('laboratory.credentials.reveal', compact('credential'));
    }
}
