<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ResolvesByUlid;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\BudgetResource;
use App\Models\Budget;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BudgetController extends Controller
{
    use ResolvesByUlid;

    public function index(Request $request): AnonymousResourceCollection
    {
        $budgets = Budget::query()
            ->with(['client', 'items'])
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->filled('client'), fn ($query) => $query->whereHas('client', fn ($client) => $client->where('ulid', $request->string('client'))))
            ->orderByDesc('id')
            ->paginate(25);

        return BudgetResource::collection($budgets);
    }

    public function show(Request $request, string $ulid): BudgetResource
    {
        $budget = $this->findByUlid(Budget::class, $ulid);

        return new BudgetResource($budget->load(['client', 'items', 'service', 'laboratoryEntry']));
    }
}
