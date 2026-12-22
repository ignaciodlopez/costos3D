<div>
    <x-page-header title="Filamentos"
                   description="Cada filamento guarda su precio por kilo. La calculadora lo usa como valor inicial y lo podés cambiar para una cotización puntual.">
        <x-slot:actions>
            @unless ($showForm)
                <button type="button" class="btn-primary" wire:click="create">Agregar filamento</button>
            @endunless
        </x-slot:actions>
    </x-page-header>

    @if ($showForm)
        <x-catalog-form :title="$form->filament ? 'Editar filamento' : 'Agregar filamento'"
                        :submit-label="$form->filament ? 'Guardar cambios' : 'Agregar filamento'">
            <x-field name="form.name" label="Nombre" class="@2xl:col-span-2" wire:model="form.name"
                     placeholder="Ej.: PLA negro" maxlength="100"/>
            <x-field name="form.type" as="select" label="Tipo" wire:model="form.type">
                @foreach ($types as $t)
                    <option value="{{ $t }}">{{ $t }}</option>
                @endforeach
            </x-field>
            <x-field name="form.price_per_kg" label="Precio por kg" prefix="$" :interpret="$form->price_per_kg"
                     wire:model.live.debounce.400ms="form.price_per_kg" inputmode="decimal" placeholder="23000"/>
            <x-field name="form.brand" label="Marca" optional class="@2xl:col-span-2" wire:model="form.brand" maxlength="60"/>
            <div class="@2xl:col-span-4">
                <label class="inline-flex items-center gap-2">
                    <input type="checkbox" wire:model="form.active" class="check">
                    Activo: aparece en la calculadora
                </label>
            </div>
        </x-catalog-form>
    @endif

    <div class="panel overflow-hidden">
        <table class="data-table">
            <caption class="sr-only">Filamentos</caption>
            <thead>
            <tr>
                <th scope="col">Nombre</th>
                <th scope="col">Tipo</th>
                <th scope="col">Marca</th>
                <th scope="col" class="num">Precio por kg</th>
                <th scope="col" class="num">Cotizaciones</th>
                <th scope="col">Estado</th>
                <th scope="col"><span class="sr-only">Acciones</span></th>
            </tr>
            </thead>
            <tbody>
            @forelse ($filaments as $filament)
                <tr wire:key="filament-{{ $filament->id }}" @class(['text-ink-soft' => ! $filament->active])>
                    <td class="max-w-56 truncate font-medium" title="{{ $filament->name }}">{{ $filament->name }}</td>
                    <td>{{ $filament->type ?? '—' }}</td>
                    <td class="max-w-40 truncate" title="{{ $filament->brand }}">{{ $filament->brand ?? '—' }}</td>
                    <td class="num">{{ money($filament->price_per_kg) }}</td>
                    <td class="num">{{ $filament->quotes_count }}</td>
                    <td>
                        <span @class(['badge-success' => $filament->active, 'badge-neutral' => ! $filament->active])>{{ $filament->active ? 'Activo' : 'Inactivo' }}</span>
                    </td>
                    <td class="text-right whitespace-nowrap">
                        <button type="button" class="btn-secondary btn-sm" wire:click="edit({{ $filament->id }})" aria-label="Editar {{ $filament->name }}">Editar</button>
                        <button type="button" class="btn-secondary btn-sm" wire:click="toggle({{ $filament->id }})"
                                aria-label="{{ $filament->active ? 'Desactivar' : 'Activar' }} {{ $filament->name }}">{{ $filament->active ? 'Desactivar' : 'Activar' }}</button>
                        <x-confirm class="btn-quiet-danger btn-sm" action="delete({{ $filament->id }})" confirm="Eliminar filamento"
                                   title="¿Eliminar el filamento «{{ $filament->name }}»?"
                                   :message="($filament->quotes_count > 0
                                        ? 'Se usó en '.$filament->quotes_count.' '.($filament->quotes_count === 1 ? 'cotización' : 'cotizaciones').'. Esas cotizaciones conservan los datos con los que se calcularon. '
                                        : '')
                                        .'Si solo querés dejar de usarlo, desactivalo: se conserva el perfil.'"
                                   aria-label="Eliminar {{ $filament->name }}">Eliminar</x-confirm>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="py-10 text-center">
                        <p class="font-medium">Todavía no cargaste filamentos.</p>
                        <p class="mt-1 text-ink-soft">Con un filamento cargado, la calculadora completa el precio por kilo sola.</p>
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
