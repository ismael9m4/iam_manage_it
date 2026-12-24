<?php

namespace App\Console\Commands;

use App\Models\Site;
use App\Services\Inventory\InventoryService;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

/**
 * Inventario inicial por sede y mes (D080/D093). Idempotente: la clave es
 * (mes, sede); si ya existe se informa y NO se modifica (registro histórico).
 *
 *   php artisan inventory:baseline --site=SIT-000001 --month=2026-12
 *   php artisan inventory:baseline --site=all        # una foto por cada sede activa
 *   php artisan inventory:baseline                   # foto global del mes actual
 */
class CreateInventoryBaseline extends Command
{
    protected $signature = 'inventory:baseline
        {--site= : Código (SIT-000001), ULID de la sede, o "all" para todas las sedes activas}
        {--month= : Mes YYYY-MM (por defecto, el mes actual)}';

    protected $description = 'Genera el inventario inicial (baseline) por sede y mes de forma idempotente.';

    public function handle(InventoryService $inventory): int
    {
        $month = (string) ($this->option('month') ?: now()->format('Y-m'));
        $siteOption = trim((string) $this->option('site'));

        if ($siteOption === '') {
            $sites = [null];
        } elseif (strtolower($siteOption) === 'all') {
            $sites = Site::where('active', true)->orderBy('id')->get()->all();
        } else {
            $site = Site::where('code', strtoupper($siteOption))->orWhere('ulid', $siteOption)->first();
            if (! $site) {
                $this->error("Sede no encontrada: {$siteOption}");

                return self::FAILURE;
            }
            $sites = [$site];
        }

        $createdCount = 0;
        foreach ($sites as $site) {
            try {
                $created = null;
                $baseline = $inventory->createBaseline($month, $site?->id, null, $created);
            } catch (ValidationException $e) {
                $this->error(collect($e->errors())->flatten()->first());

                return self::FAILURE;
            }

            $label = $site ? "{$site->code} · {$site->name}" : 'global';
            if ($created) {
                $createdCount++;
                $this->info("Baseline {$month} ({$label}) generado: {$baseline->summary['equipment']} activos.");
            } else {
                $this->line("Baseline {$month} ({$label}) ya existía: sin cambios.");
            }
        }

        $this->info("Baselines nuevos: {$createdCount}.");

        return self::SUCCESS;
    }
}
