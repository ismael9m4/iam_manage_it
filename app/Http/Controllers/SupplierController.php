<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSupplierRequest;
use App\Http\Requests\UpdateSupplierRequest;
use App\Models\Supplier;
use App\Services\SupplierService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Supplier::class);

        $suppliers = Supplier::withCount('spareParts')->orderBy('name')->paginate(15);

        return view('spare_parts.suppliers.index', ['suppliers' => $suppliers]);
    }

    public function create(): View
    {
        $this->authorize('create', Supplier::class);

        return view('spare_parts.suppliers.create');
    }

    public function store(StoreSupplierRequest $request, SupplierService $service): RedirectResponse
    {
        try {
            $supplier = $service->create($request->validated(), $request->user());
        } catch (\LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('spare_parts.suppliers.show', $supplier)->with('success', 'Proveedor registrado.');
    }

    public function show(Supplier $supplier): View
    {
        $this->authorize('view', $supplier);

        $supplier->load(['spareParts']);

        return view('spare_parts.suppliers.show', ['supplier' => $supplier]);
    }

    public function edit(Supplier $supplier): View
    {
        $this->authorize('update', $supplier);

        return view('spare_parts.suppliers.edit', ['supplier' => $supplier]);
    }

    public function update(UpdateSupplierRequest $request, Supplier $supplier, SupplierService $service): RedirectResponse
    {
        try {
            $service->update($supplier, $request->validated(), $request->user());
        } catch (\LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('spare_parts.suppliers.show', $supplier)->with('success', 'Proveedor actualizado.');
    }

    public function destroy(Request $request, Supplier $supplier, SupplierService $service): RedirectResponse
    {
        $this->authorize('delete', $supplier);

        try {
            $service->delete($supplier, $request->user());
        } catch (\LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('spare_parts.suppliers.index')->with('success', 'Proveedor eliminado.');
    }
}
