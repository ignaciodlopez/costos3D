<div>
    <x-page-header :title="$quote->part_name" :back="$backUrl" back-label="Historial">
        <x-slot:meta>
            <p class="mt-1 text-ink-soft">
                Cotización N° {{ $quote->number() }} · {{ local_datetime($quote->created_at) }}
                @if ($quote->client) · Cliente: {{ $quote->client }} @endif
            </p>
        </x-slot:meta>
        <x-slot:actions>
            <button type="button" class="btn-primary" wire:click="exportPdf(false)" wire:loading.attr="disabled" wire:target="exportPdf">
                <span wire:loading.remove wire:target="exportPdf">PDF para el cliente</span>
                <span wire:loading wire:target="exportPdf">Generando PDF…</span>
            </button>
            <button type="button" class="btn-secondary" wire:click="exportPdf(true)" wire:loading.attr="disabled" wire:target="exportPdf">PDF con desglose</button>
            @if ($hasDraft)
                <x-confirm class="btn-secondary" action="requote()" confirm="Reemplazar borrador" tone="primary"
                           title="¿Reemplazar el borrador actual?"
                           message="Tenés una cotización sin guardar en la pantalla Cotización. Recotizar esta pieza la reemplaza.">
                    Recotizar con precios actuales
                </x-confirm>
            @else
                <button type="button" class="btn-secondary" wire:click="requote">Recotizar con precios actuales</button>
            @endif
            <x-confirm class="btn-quiet-danger" action="delete()" confirm="Eliminar cotización"
                       title="¿Eliminar la cotización N° {{ $quote->number() }}?"
                       message="«{{ $quote->part_name }}» se elimina del historial y no se puede recuperar. Los perfiles de impresora y filamento no cambian.">
                Eliminar
            </x-confirm>
        </x-slot:actions>
    </x-page-header>

    <div class="grid items-start gap-6 @3xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
        <div class="space-y-4">
            <section class="panel p-4" aria-labelledby="sec-datos">
                <h2 id="sec-datos" class="section-title mb-1">Datos usados</h2>
                <p class="mb-3 text-ink-soft">Quedaron guardados al cotizar: no cambian si después modificás tarifas, impresoras o filamentos.</p>
                <dl class="grid gap-x-8 @lg:grid-cols-2">
                    @foreach ([
                        'Peso' => num($quote->weight_grams).' g',
                        'Tiempo de impresión' => $quote->durationLabel(),
                        'Impresora' => $quote->printer_name ?? 'Manual (sin perfil)',
                        'Potencia al imprimir' => num($quote->power_kw, 4).' kW',
                        'Filamento' => $quote->filament_name ?? 'Manual (sin perfil)',
                        'Precio del filamento' => money($quote->price_per_kg).' por kg',
                        'Tarifa eléctrica' => money($quote->kwh_price, 2).' por kWh',
                        'Amortización y mantención' => num($quote->amortization_pct).' %',
                        'Otras variables' => num($quote->other_pct).' %',
                        'Utilidad (recargo sobre el costo)' => num($quote->profit_pct).' %',
                    ] as $term => $value)
                        <div class="flex items-baseline justify-between gap-4 border-b border-line py-2">
                            <dt class="text-ink-soft">{{ $term }}</dt>
                            <dd class="text-right font-medium tabular-nums">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>

            @if ($quote->notes)
                <section class="panel p-4" aria-labelledby="sec-notas">
                    <h2 id="sec-notas" class="section-title mb-2">Notas</h2>
                    <p class="break-words whitespace-pre-line">{{ $quote->notes }}</p>
                </section>
            @endif
        </div>

        <section class="panel p-4 @3xl:sticky @3xl:top-6" aria-labelledby="sec-resultado">
            <h2 id="sec-resultado" class="section-title mb-3">Resultado</h2>
            <x-quote-result :input="$quote->input()" :result="$quote->breakdown()"/>
        </section>
    </div>
</div>
