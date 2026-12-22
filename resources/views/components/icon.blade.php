@props(['name'])
@php
    // Íconos de línea de 24×24. Son decorativos: el texto de al lado dice lo mismo.
    $paths = [
        'quote' => 'M6 3h12a1 1 0 0 1 1 1v16a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1zM8.5 7h7M8.5 11h2m3 0h2m-7 4h2m3 0h2',
        'history' => 'M12 8v4l3 2M3 12a9 9 0 1 0 3-6.7L3 8m0-5v5h5',
        'printer' => 'M6 9V3h12v6M6 18H4a1 1 0 0 1-1-1v-6a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v6a1 1 0 0 1-1 1h-2M6 14h12v7H6z',
        'spool' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zm0-6a3 3 0 1 0 0-6 3 3 0 0 0 0 6z',
        'settings' => 'M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6',
        'alert' => 'M12 9v4m0 4h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z',
        'info' => 'M12 16v-4m0-4h.01M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0z',
        'check' => 'M20 6 9 17l-5-5',
        'close' => 'M18 6 6 18M6 6l12 12',
        'chevron' => 'M9 6l6 6-6 6',
        'moon' => 'M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z',
    ];
    // Tamaño por defecto solo si quien lo usa no indicó uno: evita dos clases "size-*" en conflicto.
    $default = str_contains((string) $attributes->get('class'), 'size-') ? 'shrink-0' : 'size-4 shrink-0';
@endphp
<svg {{ $attributes->merge(['class' => $default]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <path d="{{ $paths[$name] }}"/>
</svg>
