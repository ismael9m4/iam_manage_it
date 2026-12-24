<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

/**
 * Matriz de permisos de mesa de ayuda e inventario (Fase 10, D098).
 *
 * Materializa EXACTAMENTE la matriz por rol para los módulos gestionados: concede
 * lo listado y retira lo no listado dentro de esos módulos. Idempotente. No toca
 * permisos de otros módulos (finanzas, equipos, etc.).
 *
 * Reglas que la matriz no puede expresar se aplican en código:
 * - Riesgo alto de cambios: sólo admin/super_admin (ChangeService::assertCanApprove).
 * - Técnico: sólo tickets con asignación vigente propia (TicketPolicy).
 */
class HelpdeskPermissionSeeder extends Seeder
{
    /** @var array<int, string> */
    public const MODULES = ['tickets', 'requests', 'changes', 'sites', 'inventory', 'cases'];

    /** @var array<string, array<int, string>> */
    public const MATRIX = [
        'admin' => [
            'tickets.view', 'tickets.create', 'tickets.update', 'tickets.delete', 'tickets.assign', 'tickets.close', 'tickets.cancel',
            'requests.view', 'requests.create', 'requests.update', 'requests.approve', 'requests.reject',
            'changes.view', 'changes.create', 'changes.update', 'changes.approve', 'changes.reject', 'changes.implement',
            'sites.view', 'sites.create', 'sites.update', 'sites.delete',
            'inventory.view', 'inventory.create', 'inventory.update', 'inventory.delete',
            'cases.view', 'cases.create', 'cases.update', 'cases.close',
        ],
        'manager' => [
            'tickets.view', 'tickets.create', 'tickets.update', 'tickets.assign',
            'requests.view', 'requests.create', 'requests.update', 'requests.approve', 'requests.reject',
            // approve sólo surte efecto en riesgo low/medium (D085).
            'changes.view', 'changes.create', 'changes.update', 'changes.approve', 'changes.reject', 'changes.implement',
            'sites.view',
            'inventory.view', 'inventory.create', 'inventory.update',
            'cases.view', 'cases.create', 'cases.update', 'cases.close',
        ],
        'technician' => [
            'tickets.view', 'tickets.update', 'tickets.close',
            'requests.view',
            'changes.view',
            'sites.view',
            'inventory.view', 'inventory.update',
            'cases.view', 'cases.update',
        ],
        'operator' => [
            'tickets.view', 'tickets.create',
            'requests.view', 'requests.create',
            'changes.view',
            'sites.view',
            'inventory.view',
            'cases.view', 'cases.create',
        ],
        'viewer' => [
            'tickets.view', 'requests.view', 'changes.view', 'sites.view', 'inventory.view', 'cases.view',
        ],
    ];

    /** @return array<int, string> */
    public static function permissionsFor(string $role): array
    {
        return static::MATRIX[$role] ?? [];
    }

    public function run(): void
    {
        static::materialize(static::MODULES, static::MATRIX);
    }

    /**
     * @param  array<int, string>  $modules
     * @param  array<string, array<int, string>>  $matrix
     */
    public static function materialize(array $modules, array $matrix): void
    {
        $managed = Permission::query()
            ->where(function ($q) use ($modules) {
                foreach ($modules as $module) {
                    $q->orWhere('name', 'like', $module.'.%');
                }
            })
            ->pluck('id', 'name');

        foreach ($matrix as $roleName => $names) {
            $role = Role::where('name', $roleName)->first();
            if (! $role) {
                continue;
            }

            $grant = collect($names)->map(fn (string $name) => Permission::firstOrCreate(
                ['name' => $name],
                ['description' => 'Permite '.$name]
            )->id);

            $revoke = $managed->except($names)->values();

            $role->permissions()->detach($revoke->all());
            $role->permissions()->syncWithoutDetaching($grant->all());
        }

        // super_admin conserva todo (bypass + permisos explícitos).
        $super = Role::where('name', 'super_admin')->first();
        $super?->permissions()->syncWithoutDetaching(Permission::pluck('id')->all());
    }
}
