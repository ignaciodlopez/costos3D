@props(['title', 'description' => null, 'back' => null, 'backLabel' => 'Volver'])
{{-- Encabezado común: título, descripción opcional y las acciones de la pantalla a la derecha. --}}
<header class="mb-6">
    @if ($back)
        <a href="{{ $back }}" wire:navigate class="link mb-2 inline-flex items-center gap-1 no-underline hover:underline">
            <x-icon name="chevron" class="size-3.5 rotate-180"/>{{ $backLabel }}
        </a>
    @endif
    <div class="flex flex-wrap items-start justify-between gap-x-6 gap-y-3">
        <div class="min-w-0">
            {{-- tabindex -1: al cambiar de pantalla el foco se mueve acá (ver app.js). --}}
            <h1 tabindex="-1" class="text-2xl font-semibold break-words focus:outline-none">{{ $title }}</h1>
            @if ($description)
                <p class="mt-1 max-w-prose text-ink-soft">{{ $description }}</p>
            @endif
            {{ $meta ?? '' }}
        </div>
        @isset($actions)
            <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
        @endisset
    </div>
</header>
