@props(['title', 'message', 'action', 'confirm' => 'Confirmar', 'tone' => 'danger'])
{{-- Botón que pide confirmación en el diálogo compartido antes de ejecutar una acción de Livewire. --}}
<button type="button" {{ $attributes }}
        x-on:click="$store.confirm.ask({ title: @js($title), message: @js($message), confirmLabel: @js($confirm), tone: @js($tone), run: () => $wire.{{ $action }} })">{{ $slot }}</button>
