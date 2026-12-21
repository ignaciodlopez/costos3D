<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Costos3D' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-screen overflow-hidden bg-slate-100 font-sans text-slate-900 antialiased">
@php
    $nav = [
        ['route' => 'calculator', 'label' => 'Calculadora', 'match' => 'calculator',
         'icon' => 'M4 3h16v18H4zM8 7h8M8 11h2m3 0h3M8 15h2m3 0h3M8 19h2m3 0h3'],
        ['route' => 'quotes.index', 'label' => 'Historial', 'match' => 'quotes.*',
         'icon' => 'M12 8v4l3 2M3 12a9 9 0 1 0 3-6.7L3 8m0-5v5h5'],
        ['route' => 'printers', 'label' => 'Impresoras', 'match' => 'printers',
         'icon' => 'M6 9V3h12v6M6 18H4a1 1 0 0 1-1-1v-6a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v6a1 1 0 0 1-1 1h-2M6 14h12v7H6z'],
        ['route' => 'filaments', 'label' => 'Filamentos', 'match' => 'filaments',
         'icon' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zm0-6a3 3 0 1 0 0-6 3 3 0 0 0 0 6z'],
        ['route' => 'settings', 'label' => 'Configuración', 'match' => 'settings',
         'icon' => 'M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6'],
    ];
@endphp
<div class="flex h-full">
    <aside class="flex w-56 shrink-0 flex-col bg-slate-900 text-slate-300">
        <div class="flex items-center gap-2 px-5 py-5">
            <svg class="size-7 text-brand-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 16V8a2 2 0 0 0-1-1.7l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.7l7 4a2 2 0 0 0 2 0l7-4a2 2 0 0 0 1-1.7z"/>
                <path d="M3.3 7 12 12l8.7-5M12 22V12"/>
            </svg>
            <div>
                <div class="text-base font-semibold text-white">Costos3D</div>
                <div class="text-xs text-slate-400">Impresión FDM</div>
            </div>
        </div>

        <nav class="flex-1 space-y-1 px-3">
            @foreach ($nav as $item)
                @php $active = request()->routeIs($item['match']); @endphp
                <a href="{{ route($item['route']) }}" wire:navigate
                   @class([
                       'flex items-center gap-3 rounded-md px-3 py-2 text-sm font-medium transition',
                       'bg-slate-800 text-white' => $active,
                       'hover:bg-slate-800/60 hover:text-white' => ! $active,
                   ])>
                    <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="{{ $item['icon'] }}"/>
                    </svg>
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>

        <div class="px-5 py-4 text-xs text-slate-500">v{{ config('nativephp.version') }}</div>
    </aside>

    <main class="flex-1 overflow-y-auto">
        <div class="mx-auto max-w-6xl px-8 py-6">
            @if (session('status'))
                <div class="mb-4 rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800"
                     x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)">
                    {{ session('status') }}
                </div>
            @endif

            {{ $slot }}
        </div>
    </main>
</div>
</body>
</html>
