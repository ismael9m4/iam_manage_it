<?php

namespace App\Http\Controllers\Api\Financial;

use App\Http\Controllers\Api\Concerns\ResolvesByUlid;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Financial\StorePaymentRequest;
use App\Http\Resources\Api\FinancialMovementResource;
use App\Models\Client;
use App\Models\FinancialMovement;
use App\Services\Finance\AllocationService;
use App\Services\Finance\PaymentService;
use Illuminate\Http\JsonResponse;
use LogicException;

class PaymentController extends Controller
{
    use ResolvesByUlid;

    public function __construct(
        private readonly PaymentService $payments,
        private readonly AllocationService $allocations,
    ) {}

    public function store(StorePaymentRequest $request): JsonResponse
    {
        /** @var Client $client */
        $client = $this->findByUlid(Client::class, $request->validated('client_ulid'));

        $data = ['payment_method_id' => $request->validated('payment_method_id')];
        $movement = $this->payments->create(
            $client,
            (float) $request->validated('amount'),
            $request->validated('concept'),
            $data,
            $request->user(),
            $request->validated('idempotency_key'),
        );

        if ($movement->wasRecentlyCreated) {
            foreach ($request->validated('allocations', []) as $allocation) {
                $charge = FinancialMovement::query()
                    ->where('ulid', $allocation['charge_ulid'])
                    ->where('client_id', $client->id)
                    ->firstOrFail();

                try {
                    $this->allocations->allocate(
                        $movement,
                        $charge,
                        (float) $allocation['amount'],
                        $request->user(),
                    );
                } catch (LogicException $e) {
                    return response()->json(['message' => $e->getMessage()], 422);
                }
            }
        }

        return (new FinancialMovementResource($movement->load(['client', 'paymentMethod'])))
            ->response()
            ->setStatusCode($movement->wasRecentlyCreated ? 201 : 200)
            ->header('X-Idempotency-Replay', $movement->wasRecentlyCreated ? 'false' : 'true');
    }
}
