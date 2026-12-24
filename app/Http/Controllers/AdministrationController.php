<?php

namespace App\Http\Controllers;

use App\Models\Module;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Fase 9-A Administration (D037/D038/D041): hub + toggle de módulos.
 * `index` requiere administration.view (middleware de ruta); el toggle
 * `modules/` (GET/PATCH) requiere administration.modules.update.
 */
class AdministrationController extends Controller
{
    /**
     * Módulos críticos cuyo estado NO puede cambiarse desde este panel:
     * administration (autolockout del propio panel) y dashboard (aplicación de entrada).
     */
    private const PROTECTED_MODULES = ['administration', 'dashboard'];

    public function index(): View
    {
        return view('administration.index');
    }

    public function modules(): View
    {
        $modules = Module::query()->orderBy('sort_order')->get();

        $protected = static::PROTECTED_MODULES;

        return view('administration.modules', compact('modules', 'protected'));
    }

    public function toggleModule(Module $module, Request $request): RedirectResponse
    {
        if (in_array($module->key, static::PROTECTED_MODULES, true)) {
            abort(403, 'No se puede cambiar el estado de este módulo.');
        }

        $module->update(['enabled' => ! $module->enabled]);

        AuditLogger::log(
            'administration.modules.toggle',
            'administration',
            $module,
            ['enabled' => ! $module->enabled],
            ['enabled' => $module->enabled],
            "Toggle del módulo {$module->name}",
            $request
        );

        $state = $module->enabled ? 'habilitado' : 'deshabilitado';

        return back()->with('success', "Módulo {$module->name} {$state}.");
    }
}
