<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ResolvesByUlid;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\AffiliationResource;
use App\Models\Affiliation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AffiliationController extends Controller
{
    use ResolvesByUlid;

    public function index(Request $request): AnonymousResourceCollection
    {
        $affiliations = Affiliation::query()
            ->with(['client', 'plan'])
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->filled('client'), fn ($query) => $query->whereHas('client', fn ($client) => $client->where('ulid', $request->string('client'))))
            ->orderByDesc('id')
            ->paginate(25);

        return AffiliationResource::collection($affiliations);
    }

    public function show(Request $request, string $ulid): AffiliationResource
    {
        $affiliation = $this->findByUlid(Affiliation::class, $ulid);

        return new AffiliationResource($affiliation->load(['client', 'plan']));
    }
}
