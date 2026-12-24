<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\PlanResource;
use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PlanController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $plans = Plan::query()
            ->when($request->filled('active'), fn ($query, $active) => $query->where('active', (bool) $request->boolean('active')))
            ->orderBy('name')
            ->paginate(25);

        return PlanResource::collection($plans);
    }
}
