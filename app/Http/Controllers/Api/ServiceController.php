<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ResolvesByUlid;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\ServiceResource;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ServiceController extends Controller
{
    use ResolvesByUlid;

    public function index(Request $request): AnonymousResourceCollection
    {
        $services = Service::query()
            ->with(['client', 'equipment', 'currentAssignment.specialist'])
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->filled('service_type'), fn ($query) => $query->where('service_type', $request->string('service_type')))
            ->when($request->filled('client'), fn ($query) => $query->whereHas('client', fn ($client) => $client->where('ulid', $request->string('client'))))
            ->orderByDesc('id')
            ->paginate(25);

        return ServiceResource::collection($services);
    }

    public function show(Request $request, string $ulid): ServiceResource
    {
        $service = $this->findByUlid(Service::class, $ulid);

        return new ServiceResource($service->load(['client', 'equipment', 'affiliation', 'currentAssignment.specialist']));
    }
}
