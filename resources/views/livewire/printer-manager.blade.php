<div>
    <x-page-header title="Impresoras"
                   description="Cada impresora guarda su potencia al imprimir. La calculadora la usa como valor inicial y la podés cambiar para una cotización puntual.">
        <x-slot:actions>
            @unless ($showForm)
                <button type="button" class="btn-primary" wire:click="create">Agregar impresora</button>
            @endunless
        </x-slot:actions>
    </x-page-header>

    @if ($showForm)
        <x-catalog-form :title="$form->printer ? 'Editar impresora' : 'Agregar impresora'"
                        :submit-label="$form->printer ? 'Guardar cambios' : 'Agregar impresora'">
            <x-field name="form.name" label="Nombre" class="@2xl:col-span-2" wire:model="form.name"
                     placeholder="Ej.: Artillery Sidewinder X2" maxlength="100"/>
            <x-field name="form.power_kw" label="Potencia al imprimir" suffix="kW" :interpret="$form->power_kw"
                     wire:model.live.debounce.400ms="form.power_kw" inputmode="decimal" placeholder="0,35"
                     hint="Figura en la fuente de poder. 350 W = 0,35 kW."/>
            <div class="@2xl:col-span-4">
                <label class="inline-flex items-center gap-2">
                    <input type="checkbox" wire:model="form.active" class="check">
                    Activa: aparece en la calculadora
                </label>
            </div>
        </x-catalog-form>
    @endif

    <div class="panel overflow-hidden">
        <table class="data-table">
            <caption class="sr-only">Impresoras</caption>
            <thead>
            <tr>
                <th scope="col">Nombre</th>
                <th scope="col" class="num">Potencia</th>
                <th scope="col" class="num">Cotizaciones</th>
                <th scope="col">Estado</th>
                <th scope="col"><span class="sr-only">Acciones</span></th>
            </tr>
            </thead>
            <tbody>
            @forelse ($printers as $printer)
                <tr wire:key="printer-{{ $printer->id }}" @class(['text-ink-soft' => ! $printer->active])>
                    <td class="max-w-64 truncate font-medium" title="{{ $printer->name }}">{{ $printer->name }}</td>
                    <td class="num">{{ num($printer->power_kw, 4) }} kW</td>
                    <td class="num">{{ $printer->quotes_count }}</td>
                    <td>
                        <span @class(['badge-success' => $printer->active, 'badge-neutral' => ! $printer->active])>{{ $printer->active ? 'Activa' : 'Inactiva' }}</span>
                    </td>
                    <td class="text-right whitespace-nowrap">
                        <button type="button" class="btn-secondary btn-sm" wire:click="edit({{ $printer->id }})" aria-label="Editar {{ $printer->name }}">Editar</button>
                        <button type="button" class="btn-secondary btn-sm" wire:click="toggle({{ $printer->id }})"
                                aria-label="{{ $printer->active ? 'Desactivar' : 'Activar' }} {{ $printer->name }}">{{ $printer->active ? 'Desactivar' : 'Activar' }}</button>
                        <x-confirm class="btn-quiet-danger btn-sm" action="delete({{ $printer->id }})" confirm="Eliminar impresora"
                                   title="¿Eliminar la impresora «{{ $printer->name }}»?"
                                   :message="($printer->quotes_count > 0
                                        ? 'Se usó en '.$printer->quotes_count.' '.($printer->quotes_count === 1 ? 'cotización' : 'cotizaciones').'. Esas cotizaciones conservan los datos con los que se calcularon. '
                                        : '')
                                        .'Si solo querés dejar de usarla, desactivala: se conserva el perfil.'"
                                   aria-label="Eliminar {{ $printer->name }}">Eliminar</x-confirm>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="py-10 text-center">
                        <p class="font-medium">Todavía no cargaste impresoras.</p>
                        <p class="mt-1 text-ink-soft">Con una impresora cargada, la calculadora completa la potencia sola.</p>
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
