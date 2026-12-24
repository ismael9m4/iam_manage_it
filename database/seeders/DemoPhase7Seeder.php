<?php

namespace Database\Seeders;

use App\Enums\EquipmentCondition;
use App\Enums\EquipmentStatus;
use App\Enums\ServicePriority;
use App\Enums\ServiceStatus;
use App\Enums\ServiceType;
use App\Models\Client;
use App\Models\Equipment;
use App\Models\EquipmentType;
use App\Models\Guarantee;
use App\Models\LabelGeneration;
use App\Models\Organization;
use App\Models\Service;
use App\Models\User;
use App\Services\EquipmentQrService;
use App\Services\LabelGenerationService;
use Illuminate\Database\Seeder;

/**
 * Datos de demostración de Fase 7 (QR / Labels / Documents + Garantías).
 * NO incluido en DatabaseSeeder: se ejecuta explícitamente con
 *   docker exec iam-manage-it-app php artisan db:seed --class=DemoPhase7Seeder
 * Idempotente. Crea: organización con branding → 2 equipos con QR → service finalizado →
 * garantía activa + sticker → generación bulk de etiquetas + certificado de relevamiento.
 */
class DemoPhase7Seeder extends Seeder
{
    public function run(): void
    {
        if (LabelGeneration::exists()) {
            $this->command?->info('DemoPhase7Seeder: los datos de demostración ya existen, se omite.');

            return;
        }

        $client = Client::first();
        if (! $client) {
            $this->command?->warn('No hay clientes; se omite la demo de Fase 7.');

            return;
        }

        $type = EquipmentType::first();
        if (! $type) {
            $this->command?->warn('No hay tipos de equipo; se omite la demo de Fase 7.');

            return;
        }

        $user = User::first();
        $qr = app(EquipmentQrService::class);
        $labels = app(LabelGenerationService::class);

        // Branding: logo inexistente (sin archivos físicos en seed), pero legal + contacto público.
        Organization::query()->first()?->update([
            'legal_text_warranty' => 'Esta garantía cubre defectos de fabricación durante el período indicado.',
            'qr_public_contact' => 'Contacto técnico: +54 11 5555-0100 · soporte@iam-manage-it.local',
        ]);

        $eq1 = $this->equipment($type, $client, 'DEMO-7-0001', 'HP', 'ProBook 450 G8', 'SN-DEMO-0001');
        $eq2 = $this->equipment($type, $client, 'DEMO-7-0002', 'Epson', 'LX-300+', 'SN-DEMO-0002');

        $qr->ensure($eq1);
        $qr->ensure($eq2);

        // Servicio finalizado (services.close ya exige finished; aquí modelamos el resultado).
        $service = Service::create([
            'number' => 'OS-'.str_pad('7100001', 7, '0', STR_PAD_LEFT),
            'client_id' => $client->id,
            'service_type' => ServiceType::Corrective,
            'priority' => ServicePriority::Normal,
            'status' => ServiceStatus::Finished,
            'requested_at' => now()->subDays(3),
            'problem_description' => 'Equipo no enciende, se reemplaza fuente.',
            'work_performed' => 'Se reemplazó la fuente de alimentación y se verificó el encendido.',
            'finished_at' => now()->subDay(),
            'summary_for_history' => 'Fuente reemplazada; prueba de encendido OK.',
            'created_by' => $user?->id,
        ]);
        $service->equipment()->attach([$eq1->id, $eq2->id]);

        // Garantía activa + sticker de garantía (genera huella sticker_generated_at).
        $guarantee = Guarantee::create([
            'service_id' => $service->id,
            'equipment_id' => $eq1->id,
            'client_id' => $client->id,
            'start_date' => now()->subDay()->toDateString(),
            'period_value' => 90,
            'period_unit' => 'days',
            'end_date' => now()->subDay()->addDays(90)->toDateString(),
            'status' => 'active',
        ]);
        $labels->stampWarrantySticker($guarantee, $user);

        // Generación bulk de etiquetas (huella append-only + auditoría descarga).
        $labels->createFromRequest(
            'warranty',
            [$eq1->id, $eq2->id],
            null,
            2,
            'medium',
            'pdf',
            $user,
        );

        $this->command?->info('DemoPhase7Seeder: datos creados (2 equipos, 1 servicio, 1 garantía, etiquetas).');
    }

    protected function equipment(EquipmentType $type, Client $client, string $code, string $brand, string $model, string $serial): Equipment
    {
        return Equipment::firstOrCreate(
            ['internal_code' => $code],
            [
                'equipment_type_id' => $type->id,
                'category' => $type->name,
                'brand' => $brand,
                'model' => $model,
                'serial_number' => $serial,
                'year' => now()->year,
                'acquired_at' => now()->subYear(),
                'owner_client_id' => $client->id,
                'location_description' => 'Sede central — oficina demo',
                'status' => EquipmentStatus::Active,
                'condition' => EquipmentCondition::Good,
            ]
        );
    }
}
