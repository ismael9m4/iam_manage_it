<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\SparePart;
use App\Models\User;
use App\Services\BudgetService;
use App\Services\SparePartService;
use App\Services\SupplierService;
use Illuminate\Database\Seeder;

/**
 * Datos de demostración de Fase 6 (Presupuestos + Repuestos). Idempotente: se ejecuta
 * explícitamente (NO incluido en DatabaseSeeder) con
 *   docker exec iam-manage-it-app php artisan db:seed --class=DemoPhase6Seeder
 * Crea el flujo completo: proveedor → repuestos → presupuesto en borrador y otro
 * recorrido hasta conversión en servicio (#29). Auditoría = actor system (CLI).
 */
class DemoPhase6Seeder extends Seeder
{
    public function run(): void
    {
        if (SparePart::where('code', 'REP-MOTOR-01')->exists()) {
            $this->command?->info('DemoPhase6Seeder: los datos de demostración ya existen, se omite.');

            return;
        }

        $client = Client::first();
        if (! $client) {
            $this->command?->warn('No hay clientes; se omite la demo de presupuestos.');

            return;
        }

        $user = User::first();
        $suppliers = app(SupplierService::class);
        $spareParts = app(SparePartService::class);
        $budgets = app(BudgetService::class);

        $supplier = $suppliers->create([
            'name' => 'Repuestos Ismael S.A.',
            'tax_id' => '30-71111111-3',
            'contact' => 'Ventas',
            'phone' => '+54 11 5555-0100',
            'email' => 'ventas@repuestosismael.example',
            'notes' => 'Proveedor de demostración (Fase 6).',
        ], $user);

        $motor = $spareParts->create([
            'code' => 'REP-MOTOR-01',
            'name' => 'Cooler Motor 12V',
            'category' => 'Motores',
            'compatible_brand' => 'Genérico',
            'cost' => 18500,
            'price' => 24600,
            'stock' => 8,
            'min_stock' => 2,
            'supplier_id' => $supplier->id,
        ], $user);

        $spareParts->create([
            'code' => 'REP-FUENTE-02',
            'name' => 'Fuente 500W',
            'category' => 'Alimentación',
            'compatible_brand' => 'ATX',
            'cost' => 48000,
            'price' => 59000,
            'stock' => 5,
            'min_stock' => 1,
            'supplier_id' => $supplier->id,
        ], $user);

        $spareParts->create([
            'code' => 'REP-PANTALLA-03',
            'name' => 'Display 15.6" LED',
            'category' => 'Pantallas',
            'cost' => 92000,
            'price' => 115000,
            'stock' => 2,
            'min_stock' => 1,
        ], $user);

        // Presupuesto demo en borrador (editable desde la UI).
        $budgets->create([
            'client_id' => $client->id,
            'issue_date' => now()->toDateString(),
            'valid_until' => now()->addDays(20)->toDateString(),
            'discount_total' => 0,
            'tax_rate' => 21,
            'notes' => 'Primer presupuesto de demostración.',
        ], [
            ['kind' => 'labor', 'description' => 'Diagnóstico y mano de obra', 'quantity' => 2, 'unit_price' => 9000, 'discount_pct' => 0],
            ['kind' => 'spare_part', 'spare_part_id' => $motor->id, 'quantity' => 1, 'unit_price' => $motor->price, 'discount_pct' => 5],
        ], $user);

        // Presupuesto demo recorriendo todo el flujo hasta conversión (#29).
        $budget = $budgets->create([
            'client_id' => $client->id,
            'issue_date' => now()->toDateString(),
            'valid_until' => now()->addDays(20)->toDateString(),
            'discount_total' => 0,
            'tax_rate' => 21,
            'notes' => 'Presupuesto demo: enviado → aprobado → convertido en servicio.',
        ], [
            ['kind' => 'labor', 'description' => 'Trabajo técnico', 'quantity' => 3, 'unit_price' => 12000, 'discount_pct' => 0],
            ['kind' => 'spare_part', 'spare_part_id' => $motor->id, 'quantity' => 2, 'unit_price' => $motor->price, 'discount_pct' => 0],
        ], $user);

        $budgets->send($budget, $user);
        $budgets->approve($budget, $user);
        $budgets->convert($budget, $user);

        $this->command?->info('DemoPhase6Seeder: proveedor, 3 repuestos y 2 presupuestos (PRE-) creados; uno convertido en servicio.');
    }
}
