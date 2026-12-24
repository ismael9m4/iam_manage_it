{{--
    Sidebar de navegación.

    Estado activo (POST-F9 RESPONSIVE / SidebarActiveStateTest):
    se decide por NOMBRE DE RUTA (`budgets.*`), no sólo por prefijo de path, para que
    el enlace siga marcado en sub-recursos como `budgets.show` o `budgets.pdf`. El
    prefijo de path queda como respaldo para rutas cuyo nombre no sigue la convención.
    El enlace activo expone `aria-current="page"`.

    Responsive: en lg+ es una columna fija en el flujo; por debajo es un cajón
    (drawer) deslizante con overlay, botón de cierre y cierre al navegar o con Escape.
--}}
@php
    $modules = \App\Models\Module::enabled()->ordered()->get()->keyBy('key');
    $user = auth()->user();

    $groups = [
        'Inicio' => ['settings', 'organizations'],
        'Clientes y afiliaciones' => ['clients', 'affiliations', 'contacts'],
        'Operaciones' => ['equipment', 'specialists', 'services', 'appointments', 'laboratory', 'spare_parts', 'guarantees', 'sites'],
        'Mesa de ayuda' => ['tickets', 'requests', 'changes', 'chat'],
        'Comercial y finanzas' => ['budgets', 'financial', 'inventory', 'cases'],
        'Información' => ['reports', 'notifications', 'audit', 'qr_labels'],
        'Administración' => ['administration'],
    ];

    $visible = function (string $key) use ($modules, $user): bool {
        return isset($modules[$key])
            && \Illuminate\Support\Facades\Route::has($key.'.index')
            && $user
            && $user->hasPermissionTo($key.'.view');
    };

    /**
     * ¿La ruta actual pertenece a este módulo? Por nombre de ruta primero
     * (cubre sub-recursos), con el prefijo de path como respaldo.
     */
    $isActive = function (string $key, array $except = []) use ($modules): bool {
        $routeName = request()->route()?->getName();
        if (! is_string($routeName)) {
            return request()->is($key.'*');
        }

        foreach ($except as $pattern) {
            if ($routeName === $pattern || \Illuminate\Support\Str::is($pattern, $routeName)) {
                return false;
            }
        }

        if ($routeName === $key.'.index' || $routeName === $key) {
            return true;
        }

        return \Illuminate\Support\Str::is($key.'.*', $routeName);
    };

    // Los sub-módulos de afiliaciones tienen enlace propio: el enlace principal no
    // debe quedar duplicado como activo cuando el usuario está dentro de ellos.
    $affiliationChildren = ['affiliations.plans.*', 'affiliations.equipment-types.*'];

    $initialOpen = null;
    foreach ($groups as $label => $keys) {
        foreach ($keys as $key) {
            if ($visible($key) && $isActive($key, $key === 'affiliations' ? $affiliationChildren : [])) {
                $initialOpen = $label;
                break 2;
            }
        }
    }

    $linkClass = fn (bool $active) => 'flex items-center gap-3 rounded px-3 py-2 text-left transition-colors '
        .($active
            ? 'bg-blue-600 font-medium text-white'
            : 'text-gray-200 hover:bg-gray-800 hover:text-white');
@endphp

<aside id="app-sidebar"
       class="fixed inset-y-0 left-0 z-50 flex w-64 max-w-[85vw] -translate-x-full transform flex-col bg-gray-900 text-white transition-transform duration-200 ease-out lg:static lg:z-auto lg:w-64 lg:max-w-none lg:translate-x-0 print:hidden"
       :class="sidebarOpen ? 'translate-x-0' : ''"
       @click.outside="sidebarOpen = false"
       aria-label="Navegación principal">

    <div class="flex items-start justify-between gap-2 border-b border-gray-700 p-4">
        <div class="min-w-0">
            <h2 class="truncate text-lg font-bold">IAM Manage IT</h2>
            <p class="mt-1 truncate text-xs text-gray-400">{{ config('app.name') }}</p>
        </div>

        {{-- Cierre del cajón: sólo cuando el sidebar es superpuesto. --}}
        <button type="button"
                @click="sidebarOpen = false"
                class="-mr-1 -mt-1 rounded p-1.5 text-gray-400 hover:bg-gray-800 hover:text-white lg:hidden"
                aria-label="Cerrar menú de navegación">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>

    <div x-data="{ open: @js($initialOpen) }" class="flex min-h-0 flex-1 flex-col">

        <nav class="min-h-0 flex-1 space-y-1 overflow-y-auto overscroll-contain p-2 sm:space-y-3">
            @php $dashboardActive = $isActive('dashboard'); @endphp
            <a href="{{ route('dashboard') }}"
               @click="sidebarOpen = false"
               @if ($dashboardActive) aria-current="page" @endif
               class="{{ $linkClass($dashboardActive) }}">
                <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                </svg>
                <span class="min-w-0 flex-1 truncate text-sm">Dashboard</span>
            </a>

            @if ($user && $user->hasPermissionTo('reports.search'))
                @php $searchActive = $isActive('search'); @endphp
                <a href="{{ route('search') }}"
                   @click="sidebarOpen = false"
                   @if ($searchActive) aria-current="page" @endif
                   class="{{ $linkClass($searchActive) }}">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z"/>
                    </svg>
                    <span class="min-w-0 flex-1 truncate text-sm">Buscar</span>
                </a>
            @endif

            @foreach ($groups as $label => $keys)
                @php
                    $items = collect($keys)->filter(fn (string $key) => $visible($key))->values();
                @endphp
                @if ($items->isNotEmpty())
                    <div>
                        <button type="button"
                                @click="open = (open === @js($label) ? null : @js($label))"
                                :aria-expanded="open === @js($label) ? 'true' : 'false'"
                                class="flex w-full items-center justify-between gap-2 rounded px-3 py-2 text-xs font-semibold uppercase tracking-wide text-gray-400 hover:bg-gray-800 hover:text-white">
                            <span class="min-w-0 truncate text-left">{{ $label }}</span>
                            <svg class="h-4 w-4 shrink-0 transition-transform" :class="open === @js($label) ? 'rotate-90' : ''"
                                 fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </button>

                        <div x-show="open === @js($label)" x-cloak x-transition.opacity class="mt-0.5 space-y-0.5">
                            @foreach ($items as $key)
                                @php
                                    $module = $modules[$key];
                                    $active = $isActive($key, $key === 'affiliations' ? $affiliationChildren : []);
                                @endphp
                                <a href="{{ route($module->key.'.index') }}"
                                   @click="sidebarOpen = false"
                                   @if ($active) aria-current="page" @endif
                                   class="{{ $linkClass($active) }}">
                                    <span class="min-w-0 flex-1 truncate text-sm">{{ $module->name }}</span>
                                    @if ($module->key === 'notifications' && $user)
                                        @php $unread = $user->unreadNotifications()->count(); @endphp
                                        @if ($unread > 0)
                                            <span class="shrink-0 rounded-full bg-red-600 px-2 py-0.5 text-xs text-white">{{ $unread }}</span>
                                        @endif
                                    @endif
                                </a>
                            @endforeach

                            @if ($label === 'Clientes y afiliaciones' && isset($modules['affiliations']) && $user && $user->hasPermissionTo('affiliations.view'))
                                @php $plansActive = $isActive('affiliations.plans'); @endphp
                                <a href="{{ route('affiliations.plans.index') }}"
                                   @click="sidebarOpen = false"
                                   @if ($plansActive) aria-current="page" @endif
                                   class="{{ $linkClass($plansActive) }}">
                                    <span class="min-w-0 flex-1 truncate text-sm">Planes</span>
                                </a>

                                @php $typesActive = $isActive('affiliations.equipment-types'); @endphp
                                <a href="{{ route('affiliations.equipment-types.index') }}"
                                   @click="sidebarOpen = false"
                                   @if ($typesActive) aria-current="page" @endif
                                   class="{{ $linkClass($typesActive) }}">
                                    <span class="min-w-0 flex-1 truncate text-sm">Tipos de equipo</span>
                                </a>
                            @endif
                        </div>
                    </div>
                @endif
            @endforeach
        </nav>

        <div class="border-t border-gray-700 p-4 text-xs text-gray-500">
            v0.1.0 · Fase 0
        </div>
    </div>
</aside>
