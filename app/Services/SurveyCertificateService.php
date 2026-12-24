<?php

namespace App\Services;

use App\Enums\EquipmentCondition;
use App\Enums\EquipmentStatus;
use App\Models\Client;
use App\Models\Equipment;
use App\Models\EquipmentType;
use App\Support\Branding;
use Carbon\CarbonImmutable;
use Dompdf\Dompdf;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\View;

/**
 * Certificado de relevamiento de la instalación (#62, #34).
 * Genera un PDF A4 con: resumen por estado (activos/con problemas/dados de baja),
 * detalle conciliado de los equipos relevados y legal de organización.
 * Conteos 'con problemas' = in_maintenance|in_laboratory|out_of_service o
 * condition public → fair|bad|non_functional.
 */
class SurveyCertificateService
{
    public function generate(
        string $scope,
        ?int $equipmentId,
        ?int $typeId,
        ?int $clientId,
    ): array {
        $equipment = $this->applyScope($scope, $equipmentId, $typeId, $clientId)
            ->with(['equipmentType', 'ownerClient'])
            ->orderBy('internal_code')
            ->get();

        $counts = $this->counts($equipment);

        $html = View::make('qr_labels.certificate_pdf', [
            'branding' => Branding::organization(),
            'scope' => $scope,
            'equipment' => $equipment,
            'counts' => $counts,
            'generatedAt' => CarbonImmutable::now(),
            'type' => $typeId ? EquipmentType::find($typeId) : null,
            'client' => $clientId ? Client::find($clientId) : null,
        ])->render();

        $dompdf = new Dompdf;
        $dompdf->getOptions()->set('isRemoteEnabled', true);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return [
            'pdf' => $dompdf->output(),
            'counts' => $counts,
            'total' => $equipment->count(),
        ];
    }

    protected function applyScope(
        string $scope,
        ?int $equipmentId,
        ?int $typeId,
        ?int $clientId,
    ) {
        return match ($scope) {
            'equipment' => Equipment::whereKey($equipmentId),
            'collection' => Equipment::where('equipment_type_id', $typeId),
            'client' => Equipment::where('owner_client_id', $clientId),
            default => Equipment::query(),
        };
    }

    /**
     * @param  Collection<int, Equipment>  $equipment
     */
    public function counts(Collection $equipment): array
    {
        $active = $equipment
            ->filter(fn (Equipment $e) => $e->status === EquipmentStatus::Active)
            ->count();
        $withProblems = $equipment
            ->filter(fn (Equipment $e) => in_array($e->status, [
                EquipmentStatus::InMaintenance,
                EquipmentStatus::InLaboratory,
                EquipmentStatus::OutOfService,
            ], true)
                || ($e->condition && in_array($e->condition, [
                    EquipmentCondition::Fair,
                    EquipmentCondition::Bad,
                    EquipmentCondition::NonFunctional,
                ], true)))
            ->count();
        $retired = $equipment
            ->filter(fn (Equipment $e) => in_array($e->status, [
                EquipmentStatus::Retired,
                EquipmentStatus::Sold,
                EquipmentStatus::Lost,
            ], true))
            ->count();

        return [
            'activos' => $active,
            'con_problemas' => $withProblems,
            'dados_de_baja' => $retired,
            'total_relevados' => $equipment->count(),
        ];
    }
}
