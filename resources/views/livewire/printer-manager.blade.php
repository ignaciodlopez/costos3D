<div>
    <header class="mb-6 flex items-end justify-between">
        <div>
            <h1 class="text-2xl font-semibold">Impresoras</h1>
            <p class="text-sm text-slate-500">El consumo aparece en la fuente de poder, o se puede medir con un medidor mientras imprime.</p>
        </div>
        @unless ($showForm)
            <button type="button" class="btn-primary" wire:click="create">+ Nueva impresora</button>
        @endunless
    </header>

    @if ($showForm)
        <form wire:submit="save" class="card mb-6">
            <h2 class="mb-4 text-base font-semibold">{{ $editingId ? 'Editar impresora' : 'Nueva impresora' }}</h2>
            <div class="grid gap-5 md:grid-cols-3">
                <div class="md:col-span-2">
                    <label class="field-label" for="name">Nombre</label>
                    <input id="name" type="text" class="field-input" wire:model="name" placeholder="Artillery Sidewinder X2" autofocus>
                    @error('name') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="field-label" for="power_kw">Consumo funcionando (kW)</label>
                    <input id="power_kw" type="text" inputmode="decimal" class="field-input" wire:model="power_kw" placeholder="0,35">
                    <p class="field-help">350 W = 0,35 kW</p>
                    @error('power_kw') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>
            <label class="mt-4 inline-flex items-center gap-2 text-sm">
                <input type="checkbox" wire:model="active" class="size-4 rounded border-slate-300">
                Activa (aparece en la calculadora)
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
                <th class="table-th text-right">Consumo</th>
                <th class="table-th text-right">Cotizaciones</th>
                <th class="table-th">Estado</th>
                <th class="table-th"></th>
            </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
            @forelse ($printers as $printer)
                <tr wire:key="printer-{{ $printer->id }}" @class(['opacity-50' => ! $printer->active])>
                    <td class="table-td font-medium text-slate-900">{{ $printer->name }}</td>
                    <td class="table-td text-right tabular-nums whitespace-nowrap">{{ num($printer->power_kw, 4) }} kW</td>
                    <td class="table-td text-right tabular-nums whitespace-nowrap">{{ $printer->quotes_count }}</td>
                    <td class="table-td">
                        <button type="button" wire:click="toggle({{ $printer->id }})"
                                @class(['rounded-full px-2 py-0.5 text-xs font-medium', 'bg-green-100 text-green-700' => $printer->active, 'bg-slate-200 text-slate-600' => ! $printer->active])>
                            {{ $printer->active ? 'Activa' : 'Inactiva' }}
                        </button>
                    </td>
                    <td class="table-td text-right whitespace-nowrap">
                        <button type="button" class="btn-secondary px-3 py-1" wire:click="edit({{ $printer->id }})">Editar</button>
                        <button type="button" class="btn-danger px-3 py-1" wire:click="delete({{ $printer->id }})"
                                wire:confirm="¿Eliminar la impresora «{{ $printer->name }}»? Las cotizaciones guardadas no se borran.">Eliminar</button>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="table-td py-8 text-center text-slate-500">Todavía no cargaste impresoras.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
