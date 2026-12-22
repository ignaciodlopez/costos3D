@props(['input', 'result'])
{{-- Precio de venta y su desglose. Lo usan la calculadora (resultado en vivo) y el detalle (resultado guardado). --}}
@php $margin = $result->margin(); @endphp
{{-- Las dos cifras que más importan, juntas y grandes: lo que se cobra y lo que cuesta. --}}
<div class="grid grid-cols-2 gap-4">
    <div class="min-w-0">
        <p class="text-xs font-semibold text-ink-soft">Precio de venta</p>
        <p class="text-price font-semibold tabular-nums text-brand-700">{{ money($result->finalPrice) }}</p>
    </div>
    <div class="min-w-0 border-l border-line pl-4">
        <p class="text-xs font-semibold text-ink-soft">Costo total</p>
        <p class="text-price font-semibold tabular-nums text-ink">{{ money($result->withOther) }}</p>
    </div>
</div>
<p class="mt-2 text-ink-soft">
    Ganancia estimada: <strong class="font-semibold tabular-nums text-ink">{{ money($result->profit()) }}</strong>
    @if ($margin !== null)
        <span class="block text-xs">Equivale a {{ num($margin, 1) }} % del precio de venta (margen).</span>
    @endif
</p>

<h3 class="mt-5 mb-1 text-xs font-semibold text-ink-soft">Cómo se calcula</h3>
<dl class="divide-y divide-line border-y border-line">
    <div class="flex items-baseline justify-between gap-4 py-2">
        <dt>Energía <span class="block text-xs text-ink-soft">{{ num($input->energyKwh(), 2) }} kWh × {{ money($input->kwhPrice, 2) }} por kWh</span></dt>
        <dd class="tabular-nums">{{ money($result->energyCost) }}</dd>
    </div>
    <div class="flex items-baseline justify-between gap-4 py-2">
        <dt>Material <span class="block text-xs text-ink-soft">{{ num($input->weightGrams, 2) }} g × {{ money($input->filamentPricePerKg) }} por kg</span></dt>
        <dd class="tabular-nums">{{ money($result->materialCost) }}</dd>
    </div>
    <div class="flex items-baseline justify-between gap-4 py-2 font-medium">
        <dt>Costo de impresión</dt>
        <dd class="tabular-nums">{{ money($result->baseCost) }}</dd>
    </div>
    <div class="flex items-baseline justify-between gap-4 py-2">
        <dt>Con amortización y mantención <span class="block text-xs text-ink-soft">+ {{ num($input->amortizationPct) }} % sobre el costo</span></dt>
        <dd class="tabular-nums">{{ money($result->withAmortization) }}</dd>
    </div>
    <div class="-mx-2 flex items-baseline justify-between gap-4 rounded-sm bg-subtle px-2 py-2 font-semibold">
        <dt>Costo total <span class="block text-xs font-normal text-ink-soft">con otras variables: + {{ num($input->otherPct) }} %</span></dt>
        <dd class="tabular-nums">{{ money($result->withOther) }}</dd>
    </div>
    <div class="-mx-2 flex items-baseline justify-between gap-4 rounded-sm bg-subtle px-2 py-2 font-semibold">
        <dt>Precio de venta <span class="block text-xs font-normal text-ink-soft">+ {{ num($input->profitPct) }} % de recargo sobre el costo total</span></dt>
        <dd class="tabular-nums">{{ money($result->finalPrice) }}</dd>
    </div>
</dl>
