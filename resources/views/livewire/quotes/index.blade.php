<div>
    <header class="mb-6 flex items-end justify-between">
        <div>
            <h1 class="text-2xl font-semibold">Historial de cotizaciones</h1>
            <p class="text-sm text-slate-500">{{ $total }} {{ $total === 1 ? 'cotización' : 'cotizaciones' }}</p>
        </div>
        <div class="flex gap-3">
            <button type="button" class="btn-secondary" wire:click="exportCsv" @disabled($total === 0)>Exportar CSV</button>
            <a href="{{ route('calculator') }}" wire:navigate class="btn-primary">+ Nueva cotización</a>
        </div>
    </header>

    <div class="card mb-4 flex flex-wrap items-end gap-4">
        <div class="min-w-64 flex-1">
            <label class="field-label" for="search">Buscar</label>
            <input id="search" type="search" class="field-input" placeholder="Pieza, cliente o notas…"
                   wire:model.live.debounce.300ms="search">
        </div>
        <div>
            <label class="field-label" for="dateFrom">Desde</label>
            <input id="dateFrom" type="date" class="field-input" wire:model.live="dateFrom">
        </div>
        <div>
            <label class="field-label" for="dateTo">Hasta</label>
            <input id="dateTo" type="date" class="field-input" wire:model.live="dateTo">
        </div>
        @if ($search !== '' || $dateFrom !== '' || $dateTo !== '')
            <button type="button" class="btn-secondary" wire:click="clearFilters">Limpiar</button>
        @endif
    </div>

    <div class="card overflow-hidden p-0">
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50">
            <tr>
                <th class="table-th">N°</th>
                <th class="table-th">Fecha</th>
                <th class="table-th">Pieza</th>
                <th class="table-th">Cliente</th>
                <th class="table-th text-right">Peso</th>
                <th class="table-th text-right">Tiempo</th>
                <th class="table-th text-right">Costo</th>
                <th class="table-th text-right">Precio final</th>
                <th class="table-th"></th>
            </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
            @forelse ($quotes as $quote)
                <tr wire:key="quote-{{ $quote->id }}" class="hover:bg-slate-50">
                    <td class="table-td tabular-nums text-slate-500">{{ str_pad($quote->id, 4, '0', STR_PAD_LEFT) }}</td>
                    <td class="table-td whitespace-nowrap">{{ local_datetime($quote->created_at) }}</td>
                    <td class="table-td font-medium text-slate-900">
                        <a href="{{ route('quotes.show', $quote) }}" wire:navigate class="hover:text-brand-600 hover:underline">{{ $quote->part_name }}</a>
                    </td>
                    <td class="table-td">{{ $quote->client ?? '—' }}</td>
                    <td class="table-td text-right tabular-nums whitespace-nowrap">{{ num($quote->weight_grams) }} g</td>
                    <td class="table-td text-right tabular-nums whitespace-nowrap">{{ $quote->durationLabel() }}</td>
                    <td class="table-td text-right tabular-nums whitespace-nowrap">{{ money($quote->with_other) }}</td>
                    <td class="table-td text-right tabular-nums whitespace-nowrap font-semibold text-slate-900">{{ money($quote->final_price) }}</td>
                    <td class="table-td text-right whitespace-nowrap">
                        <a href="{{ route('quotes.show', $quote) }}" wire:navigate class="btn-secondary px-3 py-1">Ver</a>
                        <button type="button" class="btn-danger px-3 py-1" wire:click="delete({{ $quote->id }})"
                                wire:confirm="¿Eliminar la cotización «{{ $quote->part_name }}»?">Eliminar</button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="table-td py-10 text-center text-slate-500">
                        @if ($search !== '' || $dateFrom !== '' || $dateTo !== '')
                            No hay cotizaciones que coincidan con el filtro.
                        @else
                            Todavía no guardaste cotizaciones. Calculá una y tocá «Guardar en el historial».
                        @endif
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $quotes->links() }}</div>
</div>
