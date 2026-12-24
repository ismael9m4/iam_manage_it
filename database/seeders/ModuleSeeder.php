<?php

namespace Database\Seeders;

use App\Models\Module;
use Illuminate\Database\Seeder;

class ModuleSeeder extends Seeder
{
    /**
     * Module keys aligned with docs/MODULES.md.
     * Keys use snake_case for route compatibility.
     */
    private array $modules = [
        ['key' => 'dashboard', 'name' => 'Dashboard', 'description' => 'Indicadores y accesos rápidos', 'sort_order' => 1],
        ['key' => 'settings', 'name' => 'Configuración', 'description' => 'Configuración general y organización', 'sort_order' => 2],
        // F9-A (D039): organizations existe como módulo base (multiempresa, D009/D024);
        // antes la ruta/gate ya existían pero el módulo no se registraba -> 403 latente.
        ['key' => 'organizations', 'name' => 'Organizaciones', 'description' => 'Empresa prestadora / multiempresa', 'sort_order' => 3],
        ['key' => 'clients', 'name' => 'Clientes', 'description' => 'Clientes (persona/empresa), contactos y domicilios', 'sort_order' => 10],
        ['key' => 'affiliations', 'name' => 'Afiliaciones', 'description' => 'Planes, plan_items, afiliaciones y cobertura', 'sort_order' => 11],
        ['key' => 'equipment', 'name' => 'Equipos', 'description' => 'Activos, tipos y atributos dinámicos', 'sort_order' => 12],
        ['key' => 'specialists', 'name' => 'Técnicos', 'description' => 'Personal técnico', 'sort_order' => 13],
        ['key' => 'services', 'name' => 'Servicios', 'description' => 'Órdenes/intervenciones', 'sort_order' => 14],
        ['key' => 'appointments', 'name' => 'Agenda', 'description' => 'Programación de servicios', 'sort_order' => 15],
        ['key' => 'laboratory', 'name' => 'Laboratorio', 'description' => 'Ingresos, equipos, accesorios, credenciales, egresos', 'sort_order' => 16],
        ['key' => 'budgets', 'name' => 'Presupuestos', 'description' => 'Presupuestos y cotizaciones', 'sort_order' => 17],
        ['key' => 'spare_parts', 'name' => 'Repuestos', 'description' => 'Catálogo de repuestos y proveedores', 'sort_order' => 18],
        ['key' => 'financial', 'name' => 'Finanzas', 'description' => 'Cuenta corriente, movimientos, allocations, reintegros', 'sort_order' => 20],
        ['key' => 'inventory', 'name' => 'Inventario', 'description' => 'Relevamiento/importación/exportación y cobertura', 'sort_order' => 21],
        ['key' => 'cases', 'name' => 'Casos', 'description' => 'Seguimiento técnico', 'sort_order' => 22],
        // Fase 10: mesa de ayuda, solicitudes/cambios, sedes y chatbot.
        ['key' => 'tickets', 'name' => 'Mesa de ayuda', 'description' => 'Tickets, responsables e historial', 'sort_order' => 23],
        ['key' => 'requests', 'name' => 'Solicitudes', 'description' => 'Solicitudes de servicio', 'sort_order' => 24],
        ['key' => 'changes', 'name' => 'Cambios', 'description' => 'Cambios con aprobación auditada', 'sort_order' => 25],
        ['key' => 'sites', 'name' => 'Sedes', 'description' => 'Sed donde están activos y servicios', 'sort_order' => 26],
        ['key' => 'chat', 'name' => 'Google Chat', 'description' => 'Asistente acotado de tickets e inventario', 'sort_order' => 27],
        ['key' => 'reports', 'name' => 'Reportes', 'description' => 'Informes y exportaciones', 'sort_order' => 30],
        ['key' => 'contacts', 'name' => 'Contactos', 'description' => 'Contactos de clientes', 'sort_order' => 31],
        ['key' => 'notifications', 'name' => 'Notificaciones', 'description' => 'Centro de notificaciones', 'sort_order' => 32],
        ['key' => 'audit', 'name' => 'Auditoría', 'description' => 'Registro de auditoría', 'sort_order' => 40],
        ['key' => 'qr_labels', 'name' => 'QR y Etiquetas', 'description' => 'Códigos QR y etiquetas', 'sort_order' => 41],
        ['key' => 'guarantees', 'name' => 'Garantías', 'description' => 'Garantías de servicios', 'sort_order' => 42],
        ['key' => 'administration', 'name' => 'Administración', 'description' => 'Gestión de usuarios y roles', 'sort_order' => 50],
    ];

    public function run(): void
    {
        foreach ($this->modules as $moduleData) {
            Module::firstOrCreate(
                ['key' => $moduleData['key']],
                array_merge($moduleData, [
                    'enabled' => in_array($moduleData['key'], [
                        'dashboard', 'settings', 'organizations', 'clients', 'affiliations', 'equipment',
                        'services', 'specialists', 'administration',
                        'inventory', 'cases', 'tickets', 'requests', 'changes', 'sites', 'chat',
                    ]),
                ])
            );
        }

        // F9-D: terminología visible "Especialistas" -> "Técnicos" (labels, no keys).
        Module::query()->where('key', 'specialists')->update(['name' => 'Técnicos']);

        // Separación Servicios/Agenda: nombre visible "Agenda" (label, no key:
        // appointments sigue siendo la clave técnica de rutas/módulos/permisos).
        Module::query()->where('key', 'appointments')->update(['name' => 'Agenda']);
    }
}
