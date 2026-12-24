<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCreditRequest;
use App\Http\Requests\StoreDebitRequest;
use App\Models\Client;
use App\Models\FinancialMovement;
use App\Services\Finance\CreditDebitService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CreditDebitController extends Controller
{
    public function createCredit(): View
    {
        $this->authorize('createCredit', FinancialMovement::class);

        $clients = Client::orderBy('company_name')->orderBy('first_name')->get();

        return view('finance.credits.create', compact('clients'));
    }

    public function storeCredit(StoreCreditRequest $request, CreditDebitService $service): RedirectResponse
    {
        $client = Client::findOrFail($request->validated()['client_id']);

        $service->credit(
            $client,
            (float) $request->validated()['amount'],
            $request->validated()['concept'],
            $request->validated()['subtype'],
            $request->user(),
        );

        return redirect()->route('financial.statement', $client)
            ->with('success', 'Crédito registrado correctamente.');
    }

    public function createDebit(): View
    {
        $this->authorize('createDebit', FinancialMovement::class);

        $clients = Client::orderBy('company_name')->orderBy('first_name')->get();

        return view('finance.debits.create', compact('clients'));
    }

    public function storeDebit(StoreDebitRequest $request, CreditDebitService $service): RedirectResponse
    {
        $client = Client::findOrFail($request->validated()['client_id']);

        $service->debit(
            $client,
            (float) $request->validated()['amount'],
            $request->validated()['concept'],
            $request->validated()['subtype'],
            $request->user(),
        );

        return redirect()->route('financial.statement', $client)
            ->with('success', 'Débito registrado correctamente.');
    }
}
