<?php

namespace App\Http\Controllers;

use App\Enums\FinancialMovementType;
use App\Models\Client;
use App\Models\FinancialMovement;
use App\Services\Finance\AllocationService;
use App\Services\Finance\BalanceService;
use App\Services\Finance\FinancialStateEngine;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Vista financiera general (módulo financial). D012: la cuenta corriente es una
 * proyección del libro mayor (financial_movements); no existe entidad financial_accounts.
 */
class FinanceController extends Controller
{
    public function index(Request $request, BalanceService $balance): View
    {
        $this->authorize('viewAny', Client::class);

        $clients = Client::query()
            ->withSum('financialMovements as saldo', 'amount')
            ->when($request->query('q'), function ($query, $q) {
                $query->where('company_name', 'like', "%{$q}%")
                    ->orWhere('first_name', 'like', "%{$q}%")
                    ->orWhere('last_name', 'like', "%{$q}%");
            })
            ->orderBy('company_name')
            ->orderBy('first_name')
            ->paginate(15)
            ->withQueryString();

        return view('finance.index', compact('clients'));
    }

    /**
     * Estado de cuenta / cuenta corriente de un cliente.
     */
    public function statement(
        Request $request,
        Client $client,
        BalanceService $balance,
        FinancialStateEngine $stateEngine,
    ): View {
        $this->authorize('view', $client);

        $client->load('financialMovements', 'refunds');

        $summary = $balance->summary($client);

        $allocation = app(AllocationService::class);

        // Fuentes disponibles para asignar (pagos/créditos con saldo sin asignar) y cargos abiertos.
        $availablePayments = FinancialMovement::query()
            ->where('client_id', $client->id)
            ->whereType(FinancialMovementType::Payment->value)
            ->get()
            ->filter(fn ($m) => $allocation->availableOnSource($m) > 0);

        $openCharges = FinancialMovement::query()
            ->where('client_id', $client->id)
            ->where('type', FinancialMovementType::Charge->value)
            ->get()
            ->filter(fn ($m) => $allocation->remainingOnCharge($m) > 0);

        $direction = $request->query('direction');
        $perPage = (int) ($request->query('per_page') ?: 25);
        $movements = $balance->statement($client, $direction, $perPage);

        return view('finance.statement', compact('client', 'summary', 'movements', 'availablePayments', 'openCharges'));
    }
}
