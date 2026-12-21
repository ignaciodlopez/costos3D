<div>
    <header class="mb-6 flex items-end justify-between">
        <div>
            <h1 class="text-2xl font-semibold">Filamentos</h1>
            <p class="text-sm text-slate-500">El precio por kilo varía según el tipo de filamento y la marca.</p>
        </div>
        @unless ($showForm)
            <button type="button" class="btn-primary" wire:click="create">+ Nuevo filamento</button>
        @endunless
    </header>

    @if ($showForm)
        <form wire:submit="save" class="card mb-6">
            <h2 class="mb-4 text-base font-semibold">{{ $editingId ? 'Editar filamento' : 'Nuevo filamento' }}</h2>
            <div class="grid gap-5 md:grid-cols-4">
                <div class="md:col-span-2">
                    <label class="field-label" for="name">Nombre</label>
                    <input id="name" type="text" class="field-input" wire:model="name" placeholder="PLA Negro" autofocus>
                    @error('name') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="field-label" for="type">Tipo</label>
                    <select id="type" class="field-input" wire:model="type">
                        @foreach ($types as $t)
                            <option value="{{ $t }}">{{ $t }}</option>
                        @endforeach
                    </select>
                    @error('type') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="field-label" for="brand">Marca</label>
                    <input id="brand" type="text" class="field-input" wire:model="brand" placeholder="Opcional">
                    @error('brand') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="field-label" for="price_per_kg">Precio por kg</label>
                    <input id="price_per_kg" type="text" inputmode="decimal" class="field-input" wire:model="price_per_kg" placeholder="23000">
                    @error('price_per_kg') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>
            <label class="mt-4 inline-flex items-center gap-2 text-sm">
                <input type="checkbox" wire:model="active" class="size-4 rounded border-slate-300">
                Activo (aparece en la calculadora)
            </label>
            <div class="mt-5 flex gap-3">
                <button type="submit" class="btn-primary">Guardar</button>
                <button type="button" class="btn-secondary" wire:click="cancel">Cancelar</button>
            </div>
        </form>
    @endif

    <div class="card overflow-hidden p-0">
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50">
            <tr>
                <th class="table-th">Nombre</th>
                <th class="table-th">Tipo</th>
                <th class="table-th">Marca</th>
                <th class="table-th text-right">Precio / kg</th>
                <th class="table-th text-right">Cotizaciones</th>
                <th class="table-th">Estado</th>
                <th class="table-th"></th>
            </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
            @forelse ($filaments as $filament)
                <tr wire:key="filament-{{ $filament->id }}" @class(['opacity-50' => ! $filament->active])>
                    <td class="table-td font-medium text-slate-900">{{ $filament->name }}</td>
                    <td class="table-td">{{ $filament->type ?? '—' }}</td>
                    <td class="table-td">{{ $filament->brand ?? '—' }}</td>
                    <td class="table-td text-right tabular-nums whitespace-nowrap">{{ money($filament->price_per_kg) }}</td>
                    <td class="table-td text-right tabular-nums whitespace-nowrap">{{ $filament->quotes_count }}</td>
                    <td class="table-td">
                        <button type="button" wire:click="toggle({{ $filament->id }})"
                                @class(['rounded-full px-2 py-0.5 text-xs font-medium', 'bg-green-100 text-green-700' => $filament->active, 'bg-slate-200 text-slate-600' => ! $filament->active])>
                            {{ $filament->active ? 'Activo' : 'Inactivo' }}
                        </button>
                    </td>
                    <td class="table-td text-right whitespace-nowrap">
                        <button type="button" class="btn-secondary px-3 py-1" wire:click="edit({{ $filament->id }})">Editar</button>
                        <button type="button" class="btn-danger px-3 py-1" wire:click="delete({{ $filament->id }})"
                                wire:confirm="¿Eliminar el filamento «{{ $filament->name }}»? Las cotizaciones guardadas no se borran.">Eliminar</button>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="table-td py-8 text-center text-slate-500">Todavía no cargaste filamentos.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
