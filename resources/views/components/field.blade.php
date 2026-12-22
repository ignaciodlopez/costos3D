@props([
    'name',
    'label',
    'hint' => null,
    'optional' => false,
    'prefix' => null,
    'suffix' => null,
    // Texto crudo de un campo numérico: si no está en forma canónica ("1.5", "23.000"), se muestra cómo se lee.
    'interpret' => null,
    // Origen del valor: 'profile' (del perfil), 'manual' (sin perfil) o 'modified' (cambiado para esta cotización).
    'state' => null,
    // Valor original a mostrar cuando está modificado, y acción de Livewire para volver a él.
    'reference' => null,
    'restore' => null,
    'as' => 'input',
    // Etiqueta solo para lectores de pantalla (cuando un título de grupo ya la explica a la vista).
    'hideLabel' => false,
    'id' => null,
])
@php
    $id ??= 'f-'.preg_replace('/[^A-Za-z0-9_-]/', '-', $name);
    $error = $errors->first($name);
    $reading = $interpret === null ? null : \App\Support\Decimal::interpretation($interpret);
    $describedBy = collect([$hint ? "$id-hint" : null, $reading ? "$id-reading" : null, $error ? "$id-error" : null])->filter()->implode(' ');
    $affix = $prefix ?? $suffix;
    $control = $attributes->except('class')->merge([
        'id' => $id,
        'name' => $name,
        'autocomplete' => 'off',
        'aria-describedby' => $describedBy ?: null,
    ]);
@endphp
{{-- Los mensajes aparecen cuando el campo pierde el foco (touched) o cuando se intenta guardar (submitted), no mientras se escribe. --}}
<div {{ $attributes->only('class') }} x-data="{ touched: false }" x-on:focusout="touched = true">
    <div class="flex items-baseline justify-between gap-2">
        <label for="{{ $id }}" @class(['label', 'sr-only' => $hideLabel])>
            {{ $label }}
            @if ($optional)<span class="font-normal text-ink-soft">(opcional)</span>@endif
            @if ($affix)<span class="sr-only">, en {{ $affix }}</span>@endif
        </label>
        @if ($state === 'modified')
            <span class="badge-warning mb-1">Modificado</span>
        @elseif ($state === 'profile')
            <span class="badge-neutral mb-1">Del perfil</span>
        @elseif ($state === 'manual')
            <span class="badge-neutral mb-1">Manual</span>
        @endif
    </div>

    <div @class(['flex', 'has-affix-start' => $prefix, 'has-affix-end' => $suffix])>
        @if ($prefix)<span class="affix affix-start" aria-hidden="true">{{ $prefix }}</span>@endif

        @if ($as === 'select')
            <select {{ $control->merge(['class' => 'input']) }}
                    x-bind:aria-invalid="(touched || $data.submitted) && @js((bool) $error)">{{ $slot }}</select>
        @elseif ($as === 'textarea')
            <textarea {{ $control->merge(['class' => 'input', 'rows' => 2]) }}
                      x-bind:aria-invalid="(touched || $data.submitted) && @js((bool) $error)"></textarea>
        @else
            <input {{ $control->merge(['class' => 'input', 'type' => 'text']) }}
                   x-bind:aria-invalid="(touched || $data.submitted) && @js((bool) $error)">
        @endif

        @if ($suffix)<span class="affix affix-end" aria-hidden="true">{{ $suffix }}</span>@endif
    </div>

    @if ($hint)<p id="{{ $id }}-hint" class="hint">{{ $hint }}</p>@endif
    @if ($state === 'modified' && $reference)
        <p class="hint">
            Original: {{ $reference }}
            @if ($restore)· <button type="button" class="link" wire:click="{{ $restore }}">Volver al original</button>@endif
        </p>
    @endif
    @if ($reading)
        <p id="{{ $id }}-reading" class="hint" x-show="touched" x-cloak>Se lee como <strong class="font-semibold text-ink">{{ $reading }}</strong>.</p>
    @endif
    @if ($error)
        <p id="{{ $id }}-error" class="error-text" x-show="touched || $data.submitted" x-cloak>
            <x-icon name="alert" class="mt-px size-3.5"/>{{ $error }}
        </p>
    @endif
</div>
