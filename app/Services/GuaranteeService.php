<?php

namespace App\Services;

use App\Enums\GuaranteePeriodUnit;
use App\Enums\ServiceStatus;
use App\Models\Guarantee;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use InvalidArgumentException;

/**
 * Garantías (#54–#58, DOMAIN.md §83–85, D021).
 * end_date SE CALCULA (start + período) y SE ALMACENA; active/annulled son estados persistentes;
 * "próxima a vencer"/"vencida" son derivados por fecha (nunca columnas).
 * La creación exige servicio FINALIZADO (services.close ya fija finished_at; este servicio NO lo modifica).
 */
class GuaranteeService
{
    public function create(Service $service, int $periodValue, string $periodUnit, ?User $user, ?Request $request = null): Guarantee
    {
        if ($service->status !== ServiceStatus::Finished) {
            throw new InvalidArgumentException('Solo se puede otorgar garantía a un servicio finalizado.');
        }

        $start = $service->finished_at?->toDateString() ?? today()->toDateString();
        $end = $this->computeEndDate($start, $periodValue, $periodUnit);

        $guarantee = Guarantee::create([
            'service_id' => $service->id,
            'equipment_id' => $service->equipment()->first()?->id,
            'client_id' => $service->client_id,
            'start_date' => $start,
            'period_value' => $periodValue,
            'period_unit' => $periodUnit,
            'end_date' => $end,
            'status' => 'active',
        ]);

        AuditLogger::log(
            'guarantees.create',
            'guarantees',
            $guarantee,
            valuesAfter: $guarantee->getAttributes(),
            request: $request,
        );

        return $guarantee;
    }

    public function annul(Guarantee $guarantee, string $reason, ?User $user, ?Request $request = null): Guarantee
    {
        $old = $guarantee->getAttributes();
        $guarantee->update([
            'status' => 'annulled',
            'annulled_at' => now(),
            'annulled_reason' => $reason,
            'annulled_by' => $user?->id,
        ]);

        AuditLogger::log(
            'guarantees.annul',
            'guarantees',
            $guarantee,
            valuesBefore: $old,
            valuesAfter: $guarantee->getAttributes(),
            request: $request,
        );

        return $guarantee;
    }

    protected function computeEndDate(string $start, int $periodValue, string $periodUnit): string
    {
        if ($periodValue < 1) {
            throw new InvalidArgumentException('El período debe ser mayor que 0.');
        }

        if (! in_array($periodUnit, GuaranteePeriodUnit::values(), true)) {
            throw new InvalidArgumentException('Unidad de período inválida.');
        }

        $base = Carbon::parse($start);

        return match ($periodUnit) {
            'days' => $base->copy()->addDays($periodValue)->toDateString(),
            'months' => $base->copy()->addMonths($periodValue)->toDateString(),
            'years' => $base->copy()->addYears($periodValue)->toDateString(),
        };
    }

    public static function rules(): array
    {
        return [
            'period_value' => ['required', 'integer', 'min:1', 'max:120'],
            'period_unit' => ['required', 'in:'.implode(',', GuaranteePeriodUnit::values())],
        ];
    }
}
