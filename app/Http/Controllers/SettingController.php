<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateSettingsRequest;
use App\Models\Setting;
use App\Services\AuditLogger;
use App\Services\SettingsCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Fase 9-A Settings (D040): solo keys de la whitelist de SettingsCatalog.
 * Permisos settings.view (index) / settings.update (update), ya existentes.
 */
class SettingController extends Controller
{
    public function __construct(private readonly SettingsCatalog $catalog) {}

    public function index(): View
    {
        $this->authorize('viewAny', Setting::class);

        $groups = $this->catalog->groups();

        // Carga el valor vigente (BD) o el default de la definición (nunca null de la UI).
        foreach ($groups as &$group) {
            foreach ($group['settings'] as &$setting) {
                $setting['value'] = Setting::get($setting['key'], $setting['default']);
            }
            unset($setting);
        }
        unset($group);

        return view('settings.index', compact('groups'));
    }

    public function update(UpdateSettingsRequest $request): RedirectResponse
    {
        $this->authorize('update', Setting::class);

        // Solo() interpreta `.` como anidación; intersectamos el input crudo para
        // conservar las claves literales (p. ej. `app.name`) de la whitelist.
        // Solo() interpreta `.` como anidación; intersectamos el input crudo para
        // conservar las claves literales (p. ej. `app.name`) de la whitelist.
        $input = array_intersect_key($request->input(), array_flip($this->catalog->keys()));

        $before = [];
        $after = [];
        foreach ($input as $key => $value) {
            $before[$key] = Setting::get($key);
            $after[$key] = $this->catalog->cast($key, $value);
            Setting::set($key, $after[$key], $this->catalog->definition($key)['group'] ?? 'general');
        }

        AuditLogger::log(
            'settings.update',
            'settings',
            null,
            $before,
            $after,
            'Actualización de configuración',
            $request
        );

        return back()->with('success', 'Configuración actualizada.');
    }
}
