<?php

namespace App\Http\Controllers\Api\Financial;

use App\Enums\RefundReasonCategory;
use App\Http\Controllers\Api\Concerns\ResolvesByUlid;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Financial\StoreRefundRequest;
use App\Models\Client;
use App\Services\Finance\RefundService;
use Illuminate\Http\JsonResponse;

class RefundController extends Controller
{
    use ResolvesByUlid;

    public function __construct(private readonly RefundService $refunds) {}

    public function store(StoreRefundRequest $request): JsonResponse
    {
        /** @var Client $client */
        $client = $this->findByUlid(Client::class, $request->validated('client_ulid'));

        $refund = $this->refunds->create(
            $client,
            (float) $request->validated('amount'),
            RefundReasonCategory::tryFrom($request->validated('reason_category')),
            $request->validated('reason'),
            $request->user(),
            $request->validated('idempotency_key'),
        );

        return response()->json([
            'ulid' => $refund->ulid,
            'client' => ['ulid' => $client->ulid, 'display_name' => $client->displayName()],
            'amount' => (float) $refund->amount,
            'reason_category' => $refund->reason_category?->value,
            'reason' => $refund->reason,
            'status' => $refund->status?->value,
            'status_label' => $refund->status?->label(),
            'created_at' => $refund->created_at?->toISOString(),
        ], $refund->wasRecentlyCreated ? 201 : 200)->withHeaders([
            'X-Idempotency-Replay' => $refund->wasRecentlyCreated ? 'false' : 'true',
        ]);
    }
}
