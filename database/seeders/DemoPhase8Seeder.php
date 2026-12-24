<?php

namespace Database\Seeders;

use App\Enums\EquipmentCondition;
use App\Enums\EquipmentStatus;
use App\Enums\RefundReasonCategory;
use App\Enums\ServicePriority;
use App\Enums\ServiceStatus;
use App\Enums\ServiceType;
use App\Models\Client;
use App\Models\Equipment;
use App\Models\EquipmentType;
use App\Models\FinancialMovement;
use App\Models\Guarantee;
use App\Models\Specialist;
use App\Models\User;
use App\Services\BudgetService;
use App\Services\Finance\ChargeService;
use App\Services\Finance\PaymentService;
use App\Services\Finance\RefundService;
use App\Services\LaboratoryEntryService;
use App\Services\ServiceService;
use Illuminate\Database\Seeder;

/**
 * Datos de demostración de Fase 8 (Dashboard / Reportes / Búsqueda / Notificaciones / API).
 * NO incluido en DatabaseSeeder: se ejecuta explícitamente con
 *   docker exec iam-manage-it-app php artisan db:seed --class=DemoPhase8Seeder
 * Idempotente (mover el guard de FinancialMovement con idempotency_key demo8-*).
 * Cubre: cliente con cargos + pagos parciales + saldo a favor + reintegro pendiente,
 * servicio abierto asignado y servicio cerrado con asignación (disparan notificaciones),
 * presupuesto enviado, equipo en laboratorio y garantía próxima a vencer (reportes).
 */
class DemoPhase8Seeder extends Seeder
{
    public function run(): void
    {
        if (FinancialMovement::where('idempotency_key', '3f8c4a10-8c51-4f1a-9c00-000000000001')->exists()) {
            $this->command?->info('DemoPhase8Seeder: los datos de demostración ya existen, se omite.');

            return;
        }

        $client = Client::first();
        if (! $client) {
            $this->command?->warn('No hay clientes; se omite la demo de Fase 8.');

            return;
        }

        $type = EquipmentType::first();
        if (! $type) {
            $this->command?->warn('No hay tipos de equipo; se omite la demo de Fase 8.');

            return;
        }

        $user = User::where('active', true)->first();
        $charges = app(ChargeService::class);
        $payments = app(PaymentService::class);
        $refunds = app(RefundService::class);
        $services = app(ServiceService::class);
        $budgets = app(BudgetService::class);
        $laboratory = app(LaboratoryEntryService::class);

        $specialist = Specialist::factory()->create([
            'user_id' => $user?->id,
            'first_name' => 'Demo',
            'last_name' => 'Técnico',
            'professional_type' => 'technician',
            'status' => 'active',
            'notes' => 'Especialista de demostración (Fase 8).',
        ]);

        $equipment = Equipment::firstOrCreate(
            ['internal_code' => 'DEMO-8-0001'],
            [
                'equipment_type_id' => $type->id,
                'category' => $type->name,
                'brand' => 'Hikvision',
                'model' => 'DS-7608',
                'serial_number' => 'SN-DEMO-8-0001',
                'year' => now()->year,
                'acquired_at' => now()->subMonths(3),
                'owner_client_id' => $client->id,
                'location_description' => 'Sucursal norte — planta baja',
                'status' => EquipmentStatus::Active,
                'condition' => EquipmentCondition::Good,
            ]
        );

        // Finanzas demo (ledger inmutable; idempotency keys demo8-*).
        $charges->createManual($client, 150000, 'Servicio técnico NVR y grabación', [], $user, '3f8c4a10-8c51-4f1a-9c00-000000000001');
        $charges->createManual($client, 120000, 'Cuota anual facilitación técnica', [], $user, '3f8c4a10-8c51-4f1a-9c00-000000000002');
        $payments->create($client, 100000, 'Pago parcial servicio técnico', [], $user, '3f8c4a10-8c51-4f1a-9c00-000000000101');
        $payments->create($client, 200000, 'Pago con saldo a favor', [], $user, '3f8c4a10-8c51-4f1a-9c00-000000000102');
        $refunds->create($client, 30000, RefundReasonCategory::CreditBalance,
            'Reintegro del saldo a favor de la cuenta (demo Fase 8).', $user, 'demo8-refund-1');

        // Servicio abierto con asignación (notificación al especialista en assign).
        $open = $services->create([
            'client_id' => $client->id,
            'service_type' => ServiceType::Corrective,
            'priority' => ServicePriority::High,
            'problem_description' => 'NVR pierde imagen intermitentemente en cámara 03.',
            'requested_at' => now(),
        ], [$equipment->id], $user);
        $services->schedule($open, ['scheduled_date' => now()->addDay()->toDateString(), 'scheduled_time' => '10:00'], $user);
        $services->assign($open, $specialist, $user, 'Asignación demo Fase 8');

        // Servicio cerrado con asignación (notifica al cerrar).
        $done = $services->create([
            'client_id' => $client->id,
            'service_type' => ServiceType::Corrective,
            'priority' => ServicePriority::Normal,
            'problem_description' => 'Fuente de alimentación dañada en switch de piso.',
            'requested_at' => now()->subDays(5),
        ], [$equipment->id], $user);
        $services->schedule($done, ['scheduled_date' => now()->subDays(4)->toDateString(), 'scheduled_time' => '09:00'], $user);
        $services->assign($done, $specialist, $user, 'Asignación demo Fase 8');
        $services->changeStatus($done, ServiceStatus::InProgress, [], $user);
        $services->close($done, [
            'work_performed' => 'Se reemplazó la fuente de 48V y se verificó enlace.',
            'summary_for_history' => 'Fuente de switch reemplazada; enlace restablecido.',
            'observations' => 'Cierre demo Fase 8.',
        ], $user);

        // Garantía próxima a vencer (reporte guarantees "por_vencer").
        Guarantee::create([
            'service_id' => $done->id,
            'equipment_id' => $equipment->id,
            'client_id' => $client->id,
            'start_date' => now()->subDays(75)->toDateString(),
            'period_value' => 90,
            'period_unit' => 'days',
            'end_date' => now()->addDays(15)->toDateString(),
            'status' => 'active',
        ]);

        // Presupuesto en estado "enviado".
        $budget = $budgets->create([
            'client_id' => $client->id,
            'issue_date' => now()->toDateString(),
            'valid_until' => now()->addDays(30)->toDateString(),
            'discount_total' => 0,
            'tax_rate' => 21,
            'notes' => 'Presupuesto demo Fase 8: auditoría de videovigilancia.',
        ], [
            ['kind' => 'labor', 'description' => 'Relevamiento y auditoría de cámaras', 'quantity' => 2, 'unit_price' => 18500, 'discount_pct' => 0],
        ], $user);
        $budgets->send($budget, $user);

        // Equipo en laboratorio (reporte laboratory).
        $laboratory->create([
            'client_id' => $client->id,
            'problem_report' => 'Diagnóstico de equipo demo Fase 8.',
            'intake_notes' => 'Se recibe equipo para diagnóstico completo.',
        ], [
            ['equipment_id' => $equipment->id, 'condition_in' => 'Presenta fallas intermitentes'],
        ], $user);

        $this->command?->info('DemoPhase8Seeder: finanzas (2 cargos, 2 pagos, 1 reintegro), 2 servicios, 1 garantía, 1 presupuesto enviado y 1 ingreso a laboratorio creados.');
    }
}
