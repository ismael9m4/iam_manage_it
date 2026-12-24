<?php

namespace App\Http\Controllers\Api\Financial;

use App\Http\Controllers\Api\Concerns\ResolvesByUlid;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Financial\StoreChargeRequest;
use App\Http\Resources\Api\FinancialMovementResource;
use App\Models\Client;
use App\Services\Finance\ChargeService;
use Illuminate\Http\JsonResponse;

class ChargeController extends Controller
{
    use ResolvesByUlid;

    public function __construct(private readonly ChargeService $charges) {}

    public function store(StoreChargeRequest $request): JsonResponse
    {
        /** @var Client $client */
        $client = $this->findByUlid(Client::class, $request->validated('client_ulid'));

        $movement = $this->charges->createManual(
            $client,
            (float) $request->validated('amount'),
            $request->validated('concept'),
            ['due_date' => $request->validated('due_date')],
            $request->user(),
            $request->validated('idempotency_key'),
        );

        return (new FinancialMovementResource($movement->load('client')))
            ->response()
            ->setStatusCode($movement->wasRecentlyCreated ? 201 : 200)
            ->header('X-Idempotency-Replay', $movement->wasRecentlyCreated ? 'false' : 'true');
    }
}
