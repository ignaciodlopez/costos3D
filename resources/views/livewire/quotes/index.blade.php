<div x-on:keydown.ctrl.f.window.prevent="$refs.search.focus()">
    <x-page-header title="Historial" description="Las cotizaciones guardadas, de la más reciente a la más antigua. Sus valores no cambian aunque modifiques tarifas o perfiles.">
        <x-slot:actions>
            <button type="button" class="btn-secondary" wire:click="exportCsv" wire:loading.attr="disabled" wire:target="exportCsv" @disabled($total === 0)>
                <span wire:loading.remove wire:target="exportCsv">Exportar a Excel (CSV)</span>
                <span wire:loading wire:target="exportCsv">Exportando…</span>
            </button>
            <a href="{{ route('calculator') }}" wire:navigate class="btn-primary">Nueva cotización</a>
        </x-slot:actions>
    </x-page-header>

    <form role="search" aria-label="Filtrar cotizaciones" class="mb-3 flex flex-wrap items-end gap-3" x-on:submit.prevent>
        <x-field name="search" type="search" label="Buscar" class="min-w-56 flex-1" x-ref="search"
                 wire:model.live.debounce.300ms="search" placeholder="Pieza, cliente o notas"/>
        <x-field name="dateFrom" type="date" label="Desde" wire:model.live="dateFrom"/>
        <x-field name="dateTo" type="date" label="Hasta" wire:model.live="dateTo"/>
        @if ($filtered)
            <button type="button" class="btn-secondary" wire:click="clearFilters">Limpiar filtros</button>
        @endif
    </form>

    <p class="mb-2 text-ink-soft" role="status">
        {{ $total }} {{ $total === 1 ? 'cotización' : 'cotizaciones' }}{{ $filtered ? ' con estos filtros' : '' }}
    </p>

    <div class="panel overflow-x-auto">
        <table class="data-table">
            <caption class="sr-only">Cotizaciones guardadas</caption>
            <thead>
            <tr>
                <th scope="col" class="hidden @4xl:table-cell">N°</th>
                <th scope="col">Fecha</th>
                <th scope="col">Pieza</th>
                <th scope="col" class="hidden @5xl:table-cell">Cliente</th>
                <th scope="col" class="num hidden @6xl:table-cell">Peso</th>
                <th scope="col" class="num hidden @6xl:table-cell">Tiempo</th>
                <th scope="col" class="num hidden @4xl:table-cell">Costo total</th>
                <th scope="col" class="num">Precio de venta</th>
                <th scope="col"><span class="sr-only">Acciones</span></th>
            </tr>
            </thead>
            <tbody>
            @forelse ($quotes as $quote)
                <tr wire:key="quote-{{ $quote->id }}">
                    <td class="hidden tabular-nums text-ink-soft @4xl:table-cell">{{ $quote->number() }}</td>
                    <td class="whitespace-nowrap">
                        {{ local_datetime($quote->created_at, 'd/m/Y') }}
                        <span class="block text-xs text-ink-soft">{{ local_datetime($quote->created_at, 'H:i') }}</span>
                    </td>
                    <td class="max-w-56 font-medium">
                        <a href="{{ route('quotes.show', $quote) }}" wire:navigate class="block truncate hover:text-brand-700 hover:underline" title="{{ $quote->part_name }}">{{ $quote->part_name }}</a>
                        {{-- Con poco ancho, el cliente pasa a una segunda línea en vez de una columna. --}}
                        @if ($quote->client)
                            <span class="block truncate text-xs font-normal text-ink-soft @5xl:hidden">{{ $quote->client }}</span>
                        @endif
                    </td>
                    <td class="hidden max-w-40 truncate @5xl:table-cell" title="{{ $quote->client }}">{{ $quote->client ?? '—' }}</td>
                    <td class="num hidden @6xl:table-cell">{{ num($quote->weight_grams) }} g</td>
                    <td class="num hidden @6xl:table-cell">{{ $quote->durationLabel() }}</td>
                    <td class="num hidden @4xl:table-cell">{{ money($quote->with_other) }}</td>
                    <td class="num font-semibold">{{ money($quote->final_price) }}</td>
                    <td class="text-right whitespace-nowrap">
                        <a href="{{ route('quotes.show', $quote) }}" wire:navigate class="btn-secondary btn-sm"
                           aria-label="Ver la cotización N° {{ $quote->number() }}, {{ $quote->part_name }}">Ver</a>
                        <x-confirm class="btn-quiet-danger btn-sm" action="delete({{ $quote->id }})" confirm="Eliminar cotización"
                                   title="¿Eliminar la cotización N° {{ $quote->number() }}?"
                                   message="«{{ $quote->part_name }}» se elimina del historial y no se puede recuperar. Los perfiles de impresora y filamento no cambian."
                                   aria-label="Eliminar la cotización N° {{ $quote->number() }}, {{ $quote->part_name }}">Eliminar</x-confirm>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="py-10 text-center">
                        @if ($filtered)
                            <p class="font-medium">Ninguna cotización coincide con los filtros.</p>
                            <button type="button" class="link mt-1" wire:click="clearFilters">Limpiar filtros</button>
                        @else
                            <p class="font-medium">Todavía no guardaste cotizaciones.</p>
                            <p class="mt-1 text-ink-soft">Calculá una pieza y guardala para tenerla acá.</p>
                            <a href="{{ route('calculator') }}" wire:navigate class="btn-primary mt-3">Crear la primera cotización</a>
                        @endif
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    {{ $quotes->links('pagination.compact') }}
</div>
