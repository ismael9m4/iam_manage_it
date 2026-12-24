<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ResolvesByUlid;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\LaboratoryEntryResource;
use App\Models\LaboratoryEntry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class LaboratoryController extends Controller
{
    use ResolvesByUlid;

    public function index(Request $request): AnonymousResourceCollection
    {
        $entries = LaboratoryEntry::query()
            ->with(['client', 'equipment'])
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->orderByDesc('id')
            ->paginate(25);

        return LaboratoryEntryResource::collection($entries);
    }

    public function show(Request $request, string $ulid): LaboratoryEntryResource
    {
        $entry = $this->findByUlid(LaboratoryEntry::class, $ulid);

        return new LaboratoryEntryResource($entry->load(['client', 'equipment']));
    }
}
