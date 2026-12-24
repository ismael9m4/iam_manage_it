<?php

namespace App\Http\Controllers\Api\Financial;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\FinancialMovementResource;
use App\Models\FinancialMovement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MovementController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $movements = FinancialMovement::query()
            ->with(['client', 'paymentMethod'])
            ->when($request->filled('client_ulid'), fn ($query) => $query->whereHas('client', fn ($client) => $client->where('ulid', $request->string('client_ulid'))))
            ->when($request->filled('type'), fn ($query) => $query->where('type', $request->string('type')))
            ->when($request->filled('from'), fn ($query) => $query->whereDate('occurred_at', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($query) => $query->whereDate('occurred_at', '<=', $request->date('to')))
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->paginate(25);

        return FinancialMovementResource::collection($movements);
    }
}
