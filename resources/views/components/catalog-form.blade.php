@props(['title', 'submitLabel'])
{{--
    Formulario de alta y edición de Impresoras y Filamentos.
    Esc o Cancelar cierran el formulario; si hay cambios sin guardar piden confirmación.
    Mientras hay cambios sin guardar, salir de la pantalla también pregunta (ver app.js).
--}}
<form wire:submit="save" aria-labelledby="catalog-form-title" class="panel mb-6 p-4"
      x-data="{
          submitted: false,
          dirty: false,
          leave() {
              if (! this.dirty) return $wire.cancel();
              $store.confirm.ask({
                  title: '¿Descartar los cambios?',
                  message: 'Lo que escribiste en este formulario no se guardó.',
                  confirmLabel: 'Descartar',
                  cancelLabel: 'Seguir editando',
                  run: () => $wire.cancel(),
              });
          },
      }"
      x-init="$nextTick(() => $el.querySelector('input, select')?.focus())"
      x-on:submit="submitted = true" x-on:input="dirty = true" x-on:change="dirty = true"
      x-on:keydown.escape.prevent="leave()"
      x-bind:data-unsaved="dirty">
    <h2 id="catalog-form-title" class="section-title mb-3">{{ $title }}</h2>
    <div class="grid gap-4 @2xl:grid-cols-4">
        {{ $slot }}
    </div>
    <div class="mt-4 flex flex-wrap items-center gap-2">
        <button type="submit" class="btn-primary" wire:loading.attr="disabled" wire:target="save">
            <span wire:loading.remove wire:target="save">{{ $submitLabel }}</span>
            <span wire:loading wire:target="save">Guardando…</span>
        </button>
        <button type="button" class="btn-secondary" x-on:click="leave()">Cancelar</button>
        <span class="text-xs text-ink-soft"><span class="kbd">Esc</span> para cancelar</span>
    </div>
</form>
