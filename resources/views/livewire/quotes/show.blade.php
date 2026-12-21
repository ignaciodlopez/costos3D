<div>
    <a href="{{ route('quotes.index') }}" wire:navigate class="mb-3 inline-block text-sm text-slate-500 hover:text-slate-800">← Volver al historial</a>

    <header class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm text-slate-500">Cotización N° {{ str_pad($quote->id, 4, '0', STR_PAD_LEFT) }} · {{ local_datetime($quote->created_at) }}</p>
            <h1 class="text-2xl font-semibold">{{ $quote->part_name }}</h1>
            @if ($quote->client)
                <p class="text-sm text-slate-600">Cliente: {{ $quote->client }}</p>
            @endif
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('calculator', ['desde' => $quote->id]) }}" class="btn-secondary"
               title="Abre la calculadora con esta pieza y los precios actuales">Recotizar con precios actuales</a>
            <button type="button" class="btn-secondary" wire:click="exportPdf(false)">PDF para el cliente</button>
            <button type="button" class="btn-secondary" wire:click="exportPdf(true)">PDF con desglose</button>
            <button type="button" class="btn-danger" wire:click="delete"
                    wire:confirm="¿Eliminar esta cotización?">Eliminar</button>
        </div>
    </header>

    <div class="grid gap-6 lg:grid-cols-5">
        <div class="space-y-6 lg:col-span-3">
            <section class="card">
                <h2 class="mb-4 text-base font-semibold">Datos usados</h2>
                <dl class="grid gap-x-8 gap-y-3 text-sm sm:grid-cols-2">
                    <div class="flex justify-between"><dt class="text-slate-500">Peso</dt><dd class="tabular-nums">{{ num($quote->weight_grams) }} g</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Tiempo</dt><dd class="tabular-nums">{{ $quote->durationLabel() }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Impresora</dt><dd>{{ $quote->printer_name ?? 'Manual' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Consumo</dt><dd class="tabular-nums">{{ num($quote->power_kw, 4) }} kW</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Filamento</dt><dd>{{ $quote->filament_name ?? 'Manual' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Valor 1 kg</dt><dd class="tabular-nums">{{ money($quote->price_per_kg) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Valor kWh</dt><dd class="tabular-nums">{{ money($quote->kwh_price, 2) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Amortización</dt><dd class="tabular-nums">{{ num($quote->amortization_pct) }} %</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Otras variables</dt><dd class="tabular-nums">{{ num($quote->other_pct) }} %</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Utilidad</dt><dd class="tabular-nums">{{ num($quote->profit_pct) }} %</dd></div>
                </dl>
            </section>

            @if ($quote->notes)
                <section class="card">
                    <h2 class="mb-2 text-base font-semibold">Notas</h2>
                    <p class="whitespace-pre-line text-sm text-slate-700">{{ $quote->notes }}</p>
                </section>
            @endif
        </div>

        <section class="card lg:col-span-2">
            <h2 class="mb-4 text-base font-semibold">Resultado</h2>
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between text-slate-500"><dt>Energía</dt><dd class="tabular-nums">{{ money($quote->energy_cost) }}</dd></div>
                <div class="flex justify-between text-slate-500"><dt>Material</dt><dd class="tabular-nums">{{ money($quote->material_cost) }}</dd></div>
                <div class="flex justify-between border-t border-slate-100 pt-2"><dt>Costo de impresión</dt><dd class="tabular-nums font-medium">{{ money($quote->base_cost) }}</dd></div>
                <div class="flex justify-between"><dt>Con amortización/mantención</dt><dd class="tabular-nums font-medium">{{ money($quote->with_amortization) }}</dd></div>
                <div class="flex justify-between"><dt>Con otras variables</dt><dd class="tabular-nums font-medium">{{ money($quote->with_other) }}</dd></div>
            </dl>
            <div class="mt-5 rounded-lg bg-brand-600 px-4 py-4 text-white">
                <div class="text-xs uppercase tracking-wide text-white/80">Precio final</div>
                <div class="text-3xl font-semibold tabular-nums">{{ money($quote->final_price) }}</div>
                <div class="mt-1 text-xs text-white/80">Ganancia: {{ money($quote->final_price - $quote->with_other) }}</div>
            </div>
        </section>
    </div>
</div>
