<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ResolvesByUlid;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\ClientResource;
use App\Http\Resources\Api\FinancialMovementResource;
use App\Models\Client;
use App\Models\FinancialMovement;
use App\Services\AuditLogger;
use App\Services\DocumentNormalizer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ClientController extends Controller
{
    use ResolvesByUlid;

    public function index(Request $request): AnonymousResourceCollection
    {
        $clients = Client::query()
            ->with('affiliations.plan')
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = mb_strtolower(trim($request->string('q')));
                $digits = DocumentNormalizer::digits($term);
                $digitLike = $digits !== null && strlen($digits) >= 2 ? "%{$digits}%" : null;

                $query->where(fn ($inner) => $inner
                    ->whereRaw('LOWER(first_name) LIKE ?', ["%{$term}%"])
                    ->orWhereRaw('LOWER(last_name) LIKE ?', ["%{$term}%"])
                    ->orWhereRaw('LOWER(company_name) LIKE ?', ["%{$term}%"])
                    ->orWhereRaw('LOWER(trade_name) LIKE ?', ["%{$term}%"])
                    ->orWhereRaw('LOWER(dni) LIKE ?', ["%{$term}%"])
                    ->orWhereRaw('LOWER(cuit) LIKE ?', ["%{$term}%"])
                    ->orWhereRaw('LOWER(email) LIKE ?', ["%{$term}%"])
                    ->when($digitLike, function ($inner) use ($digitLike) {
                        $inner->orWhereRaw('dni LIKE ?', [$digitLike])
                            ->orWhereRaw('cuit LIKE ?', [$digitLike]);
                    }));
            })
            ->when($request->filled('type'), fn ($query) => $query->where('type', $request->string('type')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->orderBy('id', 'desc')
            ->paginate(25);

        return ClientResource::collection($clients);
    }

    public function show(Request $request, string $ulid): ClientResource
    {
        $client = $this->findByUlid(Client::class, $ulid);

        return new ClientResource($client->load('affiliations.plan'));
    }

    /** Cuenta corriente del cliente, paginada (#38). */
    public function statement(Request $request, string $ulid): AnonymousResourceCollection
    {
        $client = $this->findByUlid(Client::class, $ulid);

        $movements = FinancialMovement::query()
            ->where('client_id', $client->id)
            ->with(['client', 'paymentMethod'])
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->paginate(25);

        return FinancialMovementResource::collection($movements);
    }

    /** Resumen de saldos del cliente (#38). */
    public function summary(Request $request, string $ulid): array
    {
        $client = $this->findByUlid(Client::class, $ulid);

        $saldo = (float) $client->financialMovements()->sum('amount');
        $cargosPendientes = (float) $client->financialMovements()
            ->where('type', 'charge')
            ->whereIn('charge_status', ['pending', 'partial'])
            ->sum('amount');
        $cargado = (float) $client->financialMovements()->where('type', 'charge')->sum('amount');
        $deuda = $cargado
            - (float) $client->financialMovements()->where('type', 'payment')->sum('amount')
            - (float) $client->financialMovements()->where('type', 'credit')->sum('amount')
            - (float) $client->financialMovements()->where('type', 'refund')->sum('amount');

        AuditLogger::log(
            action: 'api.financial.summary.viewed',
            module: 'financial',
            subject: $client,
            reason: 'Resumen financiero vía API',
            request: $request,
        );

        return [
            'client' => [
                'ulid' => $client->ulid,
                'display_name' => $client->displayName(),
                'financial_status' => $client->financial_status,
            ],
            'saldo' => round($saldo, 2),
            'cargado' => round($cargado, 2),
            'deuda_pendiente' => round($deuda, 2),
            'cargos_por_resolver' => round($cargosPendientes, 2),
        ];
    }
}
