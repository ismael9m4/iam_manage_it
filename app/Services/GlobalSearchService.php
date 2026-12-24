<?php

namespace App\Services;

use App\Enums\SpecialistProfessionalType;
use App\Models\Budget;
use App\Models\Client;
use App\Models\Equipment;
use App\Models\LaboratoryEntry;
use App\Models\Service;
use App\Models\SparePart;
use App\Models\Specialist;
use App\Models\User;

/**
 * Búsqueda global (#35, D032): LIKE por tipo de recurso, limitada a los módulos
 * que el usuario puede ver (permiso {module}.view de cada tipo + reports.search).
 * No exporta datos sensibles: subtítulos con documentos enmascarados (D09, F9-C).
 */
class GlobalSearchService
{
    /**
     * Busca y devuelve resultados agrupados por tipo.
     * Requisito mínimo: término de 2 caracteres.
     *
     * @return array<string, array<int, array{label: string, sub: string, url: string}>>
     */
    public function search(string $term, User $user, int $limitPerType = 5): array
    {
        $owner = trim($term);

        if (mb_strlen($owner) < 2) {
            return [];
        }

        $like = '%'.$owner.'%';
        $digits = DocumentNormalizer::digits($owner);
        $digitLike = $digits !== null && strlen($digits) >= 2 ? '%'.$digits.'%' : null;
        $results = [];

        if ($user->hasPermissionTo('clients.view')) {
            $clients = Client::query()
                ->where(function ($q) use ($like, $digitLike) {
                    $q->where('first_name', 'like', $like)
                        ->orWhere('last_name', 'like', $like)
                        ->orWhere('company_name', 'like', $like)
                        ->orWhere('trade_name', 'like', $like)
                        ->orWhere('dni', 'like', $like)
                        ->orWhere('cuit', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->when($digitLike, function ($q) use ($digitLike) {
                            $q->orWhere('dni', 'like', $digitLike)
                                ->orWhere('cuit', 'like', $digitLike);
                        });
                })
                ->limit($limitPerType)
                ->get()
                ->map(fn (Client $client) => [
                    'label' => $client->displayName(),
                    'sub' => trim(implode(' · ', array_filter([
                        DocumentNormalizer::mask($client->dni) ?? '',
                        DocumentNormalizer::mask($client->cuit) ?? '',
                        $client->email ?? '',
                    ]))),
                    'url' => route('clients.show', $client),
                ]);

            if ($clients->isNotEmpty()) {
                $results['Clientes'] = $clients->all();
            }
        }

        if ($user->hasPermissionTo('services.view')) {
            $services = Service::query()
                ->where('number', 'like', $like)
                ->with('client')
                ->limit($limitPerType)
                ->get()
                ->map(fn (Service $service) => [
                    'label' => $service->number,
                    'sub' => $service->client?->displayName() ?? 'Sin cliente',
                    'url' => route('services.show', $service),
                ]);

            if ($services->isNotEmpty()) {
                $results['Servicios'] = $services->all();
            }
        }

        if ($user->hasPermissionTo('equipment.view')) {
            $equipment = Equipment::query()
                ->where(function ($q) use ($like) {
                    $q->where('internal_code', 'like', $like)
                        ->orWhere('serial_number', 'like', $like)
                        ->orWhere('brand', 'like', $like)
                        ->orWhere('model', 'like', $like);
                })
                ->with('equipmentType')
                ->limit($limitPerType)
                ->get()
                ->map(fn (Equipment $item) => [
                    'label' => $item->internal_code,
                    'sub' => trim(($item->brand ?? '').' '.($item->model ?? '').' · '.($item->equipmentType?->name ?? '')),
                    'url' => route('equipment.show', $item),
                ]);

            if ($equipment->isNotEmpty()) {
                $results['Equipos'] = $equipment->all();
            }
        }

        if ($user->hasPermissionTo('budgets.view')) {
            $budgets = Budget::query()
                ->where('number', 'like', $like)
                ->with('client')
                ->limit($limitPerType)
                ->get()
                ->map(fn (Budget $budget) => [
                    'label' => $budget->number,
                    'sub' => $budget->client?->displayName() ?? 'Sin cliente',
                    'url' => route('budgets.show', $budget),
                ]);

            if ($budgets->isNotEmpty()) {
                $results['Presupuestos'] = $budgets->all();
            }
        }

        if ($user->hasPermissionTo('laboratory.view')) {
            $entries = LaboratoryEntry::query()
                ->where('number', 'like', $like)
                ->with('client')
                ->limit($limitPerType)
                ->get()
                ->map(fn (LaboratoryEntry $entry) => [
                    'label' => $entry->number,
                    'sub' => $entry->client?->displayName() ?? 'Sin cliente',
                    'url' => route('laboratory.show', $entry),
                ]);

            if ($entries->isNotEmpty()) {
                $results['Laboratorio'] = $entries->all();
            }
        }

        if ($user->hasPermissionTo('specialists.view')) {
            $specialists = Specialist::query()
                ->where(function ($q) use ($like) {
                    $q->where('first_name', 'like', $like)
                        ->orWhere('last_name', 'like', $like);
                })
                ->limit($limitPerType)
                ->get()
                ->map(fn (Specialist $specialist) => [
                    'label' => $specialist->displayName(),
                    'sub' => SpecialistProfessionalType::tryFrom($specialist->professional_type ?? '')?->label()
                        ?? ($specialist->specialty ?? ''),
                    'url' => route('specialists.show', $specialist),
                ]);

            if ($specialists->isNotEmpty()) {
                $results['Especialistas'] = $specialists->all();
            }
        }

        if ($user->hasPermissionTo('spare_parts.view')) {
            $parts = SparePart::query()
                ->where(function ($q) use ($like) {
                    $q->where('code', 'like', $like)
                        ->orWhere('name', 'like', $like);
                })
                ->limit($limitPerType)
                ->get()
                ->map(fn (SparePart $part) => [
                    'label' => trim($part->code.' · '.$part->name),
                    'sub' => $part->category ?? '',
                    'url' => route('spare_parts.show', $part),
                ]);

            if ($parts->isNotEmpty()) {
                $results['Repuestos'] = $parts->all();
            }
        }

        return $results;
    }
}
