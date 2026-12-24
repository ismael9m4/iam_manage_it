<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', config('app.name'))</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        /* Evita el destello de elementos Alpine ocultos durante la carga. */
        [x-cloak] { display: none !important; }
    </style>
    @stack('styles')
</head>
<body class="bg-gray-100">
    {{--
        `sidebarOpen` vive en el layout para que el botón del header y el drawer del
        sidebar compartan estado sin depender del orden de renderizado.
    --}}
    <div class="flex min-h-screen" x-data="{ sidebarOpen: false }" @keydown.escape.window="sidebarOpen = false">

        @auth
            {{-- Capa oscura del menú en móvil: cierra al tocar fuera. --}}
            <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false"
                 class="fixed inset-0 z-40 bg-gray-900/60 lg:hidden"
                 aria-hidden="true"></div>

            @include('components.sidebar')
        @endauth

        <div class="flex min-w-0 flex-1 flex-col">
            @auth
                <header class="border-b bg-white shadow-sm">
                    <div class="flex items-center gap-3 px-3 py-3 sm:px-4 lg:px-6">
                        {{-- Botón de menú: sólo móvil/tablet (el sidebar es fijo en lg+). --}}
                        <button type="button"
                                @click="sidebarOpen = true"
                                class="-ml-1 rounded p-2 text-gray-600 hover:bg-gray-100 hover:text-gray-900 lg:hidden"
                                aria-controls="app-sidebar"
                                aria-label="Abrir menú de navegación">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                            </svg>
                        </button>

                        {{-- min-w-0 + truncate: un título largo no rompe la barra ni empuja
                             el contenido fuera de pantalla en móviles. --}}
                        <h1 class="min-w-0 flex-1 truncate text-base font-semibold text-gray-800 sm:text-lg">
                            @yield('header-title', config('app.name'))
                        </h1>

                        <div class="flex shrink-0 items-center gap-2 sm:gap-4">
                            <span class="hidden max-w-[10rem] truncate text-sm text-gray-600 sm:inline" title="{{ auth()->user()->name }}">
                                {{ auth()->user()->name }}
                            </span>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="whitespace-nowrap rounded px-2 py-1 text-sm text-red-600 hover:bg-red-50 hover:text-red-800">
                                    Salir
                                </button>
                            </form>
                        </div>
                    </div>
                </header>
            @endauth

            <main class="min-w-0 flex-1 p-3 sm:p-4 lg:p-6">
                @if (session('success'))
                    <div class="mb-4 rounded border border-green-300 bg-green-100 p-3 text-sm text-green-800 sm:p-4">
                        {{ session('success') }}
                    </div>
                @endif

                @if (session('error'))
                    <div class="mb-4 rounded border border-red-300 bg-red-100 p-3 text-sm text-red-800 sm:p-4">
                        {{ session('error') }}
                    </div>
                @endif

                @if ($errors->any() && ! $errors->has('items'))
                    <div class="mb-4 rounded border border-red-300 bg-red-100 p-3 text-sm text-red-800 sm:p-4">
                        <ul class="list-inside list-disc space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
    @stack('scripts')
</body>
</html>
