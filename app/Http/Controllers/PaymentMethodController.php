<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePaymentMethodRequest;
use App\Models\PaymentMethod;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PaymentMethodController extends Controller
{
    public function index(): View
    {
        $this->authorize('view', PaymentMethod::class);

        $methods = PaymentMethod::orderBy('active', 'desc')->orderBy('name')->get();

        return view('finance.payment-methods.index', compact('methods'));
    }

    public function create(): View
    {
        $this->authorize('manage', PaymentMethod::class);

        return view('finance.payment-methods.create');
    }

    public function store(StorePaymentMethodRequest $request): RedirectResponse
    {
        PaymentMethod::create($request->validated());

        return redirect()->route('financial.payment-methods.index')
            ->with('success', 'Método de pago creado.');
    }

    public function destroy(PaymentMethod $method): RedirectResponse
    {
        $this->authorize('manage', $method);

        if (PaymentMethod::where('reference')->exists()) {
            return back()->with('error', 'No se puede eliminar un método en uso.');
        }

        // D025/D025: los métodos de pago se desactivan, no se eliminan de forma destructiva.
        $method->forceFill(['active' => false])->save();

        return back()->with('success', 'Método de pago desactivado.');
    }
}
