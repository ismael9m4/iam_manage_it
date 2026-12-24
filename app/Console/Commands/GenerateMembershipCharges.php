<?php

namespace App\Console\Commands;

use App\Models\Affiliation;
use App\Services\Finance\ChargeService;
use Illuminate\Console\Command;

/**
 * Genera cuotas de membresía de las afiliaciones activas para un período.
 * Idempotente (D010/D013/#86): el índice único parcial sobre
 * (affiliation_id, period_year, period_month) WHERE subtype='membership_fee'
 * impide duplicar cuotas aunque el scheduler se reejecute.
 */
class GenerateMembershipCharges extends Command
{
    protected $signature = 'finance:generate-membership-charges {--year= : Año del período (por defecto: actual)} {--month= : Mes del período (por defecto: actual)}';

    protected $description = 'Genera cuotas de membresía de afiliaciones activas (idempotente).';

    public function handle(ChargeService $charges): int
    {
        $year = (int) ($this->option('year') ?: now()->year);
        $month = (int) ($this->option('month') ?: now()->month);

        $affected = 0;

        Affiliation::query()
            ->where('status', 'active')
            ->orderBy('id')
            ->chunkById(100, function ($affiliations) use (&$affected, $charges, $year, $month) {
                foreach ($affiliations as $affiliation) {
                    $charges->generateMembershipFee($affiliation, $year, $month);
                    $affected++;
                }
            });

        $this->info("Cuotas de membresía procesadas para período {$year}-{$month}: {$affected} afiliaciones.");

        return self::SUCCESS;
    }
}
