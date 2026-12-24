<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ResolvesByUlid;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\EquipmentResource;
use App\Models\Equipment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class EquipmentController extends Controller
{
    use ResolvesByUlid;

    public function index(Request $request): AnonymousResourceCollection
    {
        $equipment = Equipment::query()
            ->with(['equipmentType', 'ownerClient', 'parent'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = mb_strtolower(trim($request->string('q')));
                $query->where(fn ($inner) => $inner
                    ->whereRaw('LOWER(internal_code) LIKE ?', ["%{$term}%"])
                    ->orWhereRaw('LOWER(brand) LIKE ?', ["%{$term}%"])
                    ->orWhereRaw('LOWER(model) LIKE ?', ["%{$term}%"])
                    ->orWhereRaw('LOWER(serial_number) LIKE ?', ["%{$term}%"]));
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->filled('type'), fn ($query) => $query->whereHas('equipmentType', fn ($type) => $type->where('ulid', $request->string('type'))))
            ->orderByDesc('id')
            ->paginate(25);

        return EquipmentResource::collection($equipment);
    }

    public function show(Request $request, string $ulid): EquipmentResource
    {
        $equipment = $this->findByUlid(Equipment::class, $ulid);

        return new EquipmentResource($equipment->load(['equipmentType', 'ownerClient', 'currentAffiliation.plan', 'parent']));
    }
}
