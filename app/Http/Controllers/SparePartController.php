<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSparePartRequest;
use App\Http\Requests\UpdateSparePartRequest;
use App\Models\SparePart;
use App\Models\Supplier;
use App\Services\SparePartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SparePartController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', SparePart::class);

        $parts = SparePart::query()
            ->with(['supplier'])
            ->category($request->query('category'))
            ->search($request->query('q'))
            ->orderBy('code')
            ->paginate(15)
            ->withQueryString();

        return view('spare_parts.index', [
            'parts' => $parts,
            'categories' => SparePart::whereNotNull('category')->distinct()->orderBy('category')->pluck('category'),
            'filters' => [
                'category' => $request->query('category'),
                'q' => $request->query('q'),
            ],
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', SparePart::class);

        return view('spare_parts.create', ['suppliers' => Supplier::orderBy('name')->get()]);
    }

    public function store(StoreSparePartRequest $request, SparePartService $service): RedirectResponse
    {
        try {
            $part = $service->create($request->validated(), $request->user());
        } catch (\LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('spare_parts.show', $part)->with('success', 'Repuesto '.$part->code.' registrado.');
    }

    public function show(SparePart $spare_part): View
    {
        $this->authorize('view', $spare_part);

        $spare_part->load(['supplier']);

        return view('spare_parts.show', ['part' => $spare_part]);
    }

    public function edit(SparePart $spare_part): View
    {
        $this->authorize('update', $spare_part);

        $spare_part->load(['supplier']);

        return view('spare_parts.edit', [
            'part' => $spare_part,
            'suppliers' => Supplier::orderBy('name')->get(),
        ]);
    }

    public function update(UpdateSparePartRequest $request, SparePart $spare_part, SparePartService $service): RedirectResponse
    {
        try {
            $service->update($spare_part, $request->validated(), $request->user());
        } catch (\LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('spare_parts.show', $spare_part)->with('success', 'Repuesto actualizado.');
    }

    public function destroy(Request $request, SparePart $spare_part, SparePartService $service): RedirectResponse
    {
        $this->authorize('delete', $spare_part);

        try {
            $service->delete($spare_part, $request->user());
        } catch (\LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('spare_parts.index')->with('success', 'Repuesto eliminado.');
    }
}
