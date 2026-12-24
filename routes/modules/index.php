<?php

use Illuminate\Support\Facades\Route;

// Módulos con rutas dedicadas (recursos completos) gestionados fuera de este loop.
require __DIR__.'/clients.php';
require __DIR__.'/affiliations.php';
require __DIR__.'/financial.php';
require __DIR__.'/equipment.php';
require __DIR__.'/specialists.php';
require __DIR__.'/services.php';
require __DIR__.'/appointments.php';
require __DIR__.'/laboratory.php';
require __DIR__.'/budgets.php';
require __DIR__.'/spare_parts.php';
// Fase 7 — QR / Labels / Documents + Garantías (rutas dedicadas, permissions propias).
require __DIR__.'/qr_labels.php';
require __DIR__.'/guarantees.php';
// Fase 8 — Reportes (rutas dedicadas; exports auditados).
require __DIR__.'/reports.php';
// Fase 8 — Notificaciones (centro personal del usuario).
require __DIR__.'/notifications.php';
// Fase 9-A — Settings (D040) y Administration (D037/D038/D041): salen del loop genérico.
require __DIR__.'/settings.php';
require __DIR__.'/administration.php';

// POST-F9 #4 — Organizaciones: CRUD dedicado, sale del loop genérico.
require __DIR__.'/organizations.php';

// Fase 10 — Mesa de ayuda, sedes, inventario operativo y casos dejan de ser scaffolds.
require __DIR__.'/helpdesk.php';
require __DIR__.'/sites.php';
require __DIR__.'/inventory.php';
require __DIR__.'/cases.php';
require __DIR__.'/chat.php';

$modules = [
    'contacts',
    'audit',
];

foreach ($modules as $module) {
    Route::prefix($module)
        ->as("{$module}.")
        ->middleware(['web', 'auth', "module.active:{$module}", "permission:{$module}.view"])
        ->group(function () use ($module) {
            Route::get('/', fn () => view("{$module}.index"))->name('index');
        });
}
