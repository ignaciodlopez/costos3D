<!DOCTYPE html>
<html lang="es-AR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Costos3D' }}</title>
    {{-- Tema antes de pintar, para que no haya un destello claro. Oscuro por defecto; se cambia desde el menú. --}}
    <script>
        try { document.documentElement.dataset.theme = localStorage.getItem('theme') === 'light' ? 'light' : 'dark'; }
        catch (e) { document.documentElement.dataset.theme = 'dark'; }
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-screen overflow-hidden">
@php
    // Secciones de uso frecuente. Copia de seguridad vive dentro de Configuración.
    $nav = [
        ['route' => 'calculator', 'label' => 'Cotización', 'match' => 'calculator', 'icon' => 'quote'],
        ['route' => 'quotes.index', 'label' => 'Historial', 'match' => 'quotes.*', 'icon' => 'history'],
        ['route' => 'printers', 'label' => 'Impresoras', 'match' => 'printers', 'icon' => 'printer'],
        ['route' => 'filaments', 'label' => 'Filamentos', 'match' => 'filaments', 'icon' => 'spool'],
        ['route' => 'settings', 'label' => 'Configuración', 'match' => ['settings', 'backup'], 'icon' => 'settings'],
    ];
@endphp

<a href="#contenido" class="sr-only z-50 rounded-md bg-surface px-3 py-2 font-medium focus:not-sr-only focus:fixed focus:top-2 focus:left-2">
    Saltar al contenido
</a>

<div class="flex h-full">
    {{-- Con ventanas angostas el menú queda solo con íconos; el texto sigue disponible para lectores de pantalla. --}}
    <aside class="flex w-52 shrink-0 flex-col border-r border-line bg-surface max-[960px]:w-14">
        <div class="flex h-14 items-center gap-2 border-b border-line px-4 max-[960px]:justify-center max-[960px]:px-0">
            <span class="grid size-7 shrink-0 place-items-center rounded-md bg-action text-xs font-bold text-white" aria-hidden="true">3D</span>
            <span class="text-lg font-semibold max-[960px]:sr-only">Costos3D</span>
        </div>

        <nav aria-label="Principal" class="flex-1 space-y-1 p-2">
            @foreach ($nav as $item)
                <a href="{{ route($item['route']) }}" wire:navigate class="nav-link max-[960px]:justify-center max-[960px]:px-0"
                   title="{{ $item['label'] }}"
                   @if (request()->routeIs($item['match'])) aria-current="page" @endif>
                    <x-icon :name="$item['icon']" class="size-[18px] shrink-0"/>
                    <span class="max-[960px]:sr-only">{{ $item['label'] }}</span>
                </a>
            @endforeach
        </nav>

        <div class="space-y-2 border-t border-line p-2 text-xs text-ink-soft">
            {{-- Interruptor de tema: la preferencia se guarda en este equipo. --}}
            <button type="button" class="nav-link w-full max-[960px]:justify-center max-[960px]:px-0"
                    x-data="{ dark: (() => { try { return localStorage.getItem('theme') !== 'light' } catch (e) { return true } })() }"
                    x-on:click="dark = !dark; document.documentElement.dataset.theme = dark ? 'dark' : 'light'; try { localStorage.setItem('theme', dark ? 'dark' : 'light') } catch (e) {}"
                    x-bind:aria-pressed="dark.toString()" title="Tema oscuro">
                <x-icon name="moon" class="size-[18px] shrink-0"/>
                <span class="max-[960px]:sr-only">Tema oscuro</span>
                <span class="ml-auto text-xs max-[960px]:sr-only" x-text="dark ? 'Sí' : 'No'"></span>
            </button>
            <p class="px-2 max-[960px]:px-0 max-[960px]:text-center"><span class="max-[960px]:sr-only">Versión </span>{{ config('nativephp.version') }}</p>
        </div>
    </aside>

    <main id="contenido" class="@container min-w-0 flex-1 overflow-y-auto">
        <div class="mx-auto w-full max-w-6xl px-6 py-6 @3xl:px-8">
            {{ $slot }}
        </div>
    </main>
</div>

{{-- Avisos de guardado y errores: no tapan el contenido y se anuncian sin interrumpir. --}}
<div x-data="notifications(@js(array_values(array_filter([
         session('status') ? ['message' => session('status'), 'type' => 'success'] : null,
         session('error') ? ['message' => session('error'), 'type' => 'error'] : null,
     ]))))"
     x-on:notify.window="add($event.detail.message, $event.detail.type ?? 'success')"
     class="pointer-events-none fixed right-4 bottom-4 z-40 flex w-[min(26rem,calc(100vw-2rem))] flex-col gap-2"
     aria-live="polite" aria-atomic="false">
    <template x-for="item in items" :key="item.id">
        <div class="pointer-events-auto bg-surface shadow-sm"
             :role="item.type === 'error' ? 'alert' : 'status'">
            <div class="alert" :class="item.type === 'error' ? 'alert-danger' : 'alert-success'">
                <span class="mt-0.5" aria-hidden="true">
                    <x-icon name="check" x-show="item.type !== 'error'"/>
                    <x-icon name="alert" x-show="item.type === 'error'"/>
                </span>
                <p class="min-w-0 flex-1 break-words" x-text="item.message"></p>
                <button type="button" class="-m-1 rounded-sm p-1 hover:bg-subtle" x-on:click="remove(item.id)" aria-label="Cerrar aviso">
                    <x-icon name="close"/>
                </button>
            </div>
        </div>
    </template>
</div>

{{-- Confirmaciones: <dialog> nativo. El botón seguro (cancelar) recibe el foco primero. --}}
<dialog id="confirm-dialog" class="confirm-dialog" x-data
        aria-labelledby="confirm-title" aria-describedby="confirm-message"
        x-on:close="$store.confirm.run = null">
    <div class="p-5">
        <h2 id="confirm-title" class="section-title" x-text="$store.confirm.title"></h2>
        <p id="confirm-message" class="mt-2 whitespace-pre-line text-ink-soft" x-text="$store.confirm.message"></p>
    </div>
    <div class="flex justify-end gap-2 rounded-b-lg border-t border-line bg-canvas px-5 py-3">
        <button type="button" class="btn-secondary" autofocus x-on:click="$store.confirm.close()" x-text="$store.confirm.cancelLabel"></button>
        <button type="button" :class="$store.confirm.tone === 'danger' ? 'btn-danger' : 'btn-primary'"
                x-on:click="$store.confirm.accept()" x-text="$store.confirm.confirmLabel"></button>
    </div>
</dialog>
</body>
</html>
