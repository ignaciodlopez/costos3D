@props(['current'])
{{-- Secciones de Configuración. Cada una es una pantalla propia: el guardado de una no mezcla datos con la otra. --}}
<nav aria-label="Secciones de configuración" class="mb-6 flex gap-1 border-b border-line">
    <a href="{{ route('settings') }}" wire:navigate class="tab-link" @if ($current === 'settings') aria-current="page" @endif>Tarifas y formato</a>
    <a href="{{ route('backup') }}" wire:navigate class="tab-link" @if ($current === 'backup') aria-current="page" @endif>Copia de seguridad</a>
</nav>
