<div>
    <header class="mb-6 flex items-end justify-between">
        <div>
            <h1 class="text-2xl font-semibold">Calculadora de costos</h1>
            <p class="text-sm text-slate-500">Cargá el peso y el tiempo que te da el slicer. El resultado se actualiza mientras escribís.</p>
        </div>
        <button type="button" class="btn-secondary" wire:click="newQuote">Nueva cotización</button>
    </header>

    <div class="grid gap-6 lg:grid-cols-5">
        {{-- Columna de datos --}}
        <div class="space-y-6 lg:col-span-3">
            <section class="card">
                <h2 class="mb-4 text-base font-semibold">Modelo a imprimir</h2>
                <div class="grid gap-5 sm:grid-cols-3">
                    <div>
                        <label class="field-label" for="weightGrams">Peso (gramos)</label>
                        <input id="weightGrams" type="text" inputmode="decimal" class="field-input" placeholder="400"
                               wire:model.live.debounce.300ms="weightGrams" autofocus>
                        @error('weightGrams') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="field-label" for="hours">Tiempo: horas</label>
                        <input id="hours" type="text" inputmode="numeric" class="field-input" placeholder="16"
                               wire:model.live.debounce.300ms="hours">
                        @error('hours') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="field-label" for="mins">Tiempo: minutos</label>
                        <input id="mins" type="text" inputmode="numeric" class="field-input" placeholder="0"
                               wire:model.live.debounce.300ms="mins">
                        @error('mins') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                </div>
                @if ($input)
                    <p class="field-help mt-3">
                        Total: {{ num($input->minutes, 0) }} minutos ({{ num($input->minutes / 60, 2) }} h)
                    </p>
                @endif
            </section>

            <section class="card">
                <h2 class="mb-4 text-base font-semibold">Máquina y material</h2>
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label class="field-label" for="printerId">Impresora</label>
                        <select id="printerId" class="field-input" wire:model.live="printerId">
                            <option value="">— Manual —</option>
                            @foreach ($printers as $printer)
                                <option value="{{ $printer->id }}">{{ $printer->name }}</option>
                            @endforeach
                        </select>
                        @if ($printers->isEmpty())
                            <p class="field-help"><a href="{{ route('printers') }}" wire:navigate class="text-brand-600 underline">Cargá una impresora</a> para no escribir el consumo cada vez.</p>
                        @endif
                    </div>
                    <div>
                        <label class="field-label" for="powerKw">Consumo funcionando (kW)</label>
                        <input id="powerKw" type="text" inputmode="decimal" class="field-input"
                               wire:model.live.debounce.300ms="powerKw">
                        <p class="field-help">Aparece en la fuente de poder o se mide mientras imprime.</p>
                        @error('powerKw') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="field-label" for="filamentId">Filamento</label>
                        <select id="filamentId" class="field-input" wire:model.live="filamentId">
                            <option value="">— Manual —</option>
                            @foreach ($filaments as $filament)
                                <option value="{{ $filament->id }}">{{ $filament->label() }}{{ $filament->type ? ' · '.$filament->type : '' }}</option>
                            @endforeach
                        </select>
                        @if ($filaments->isEmpty())
                            <p class="field-help"><a href="{{ route('filaments') }}" wire:navigate class="text-brand-600 underline">Cargá un filamento</a> para no escribir el precio cada vez.</p>
                        @endif
                    </div>
                    <div>
                        <label class="field-label" for="pricePerKg">Valor de 1 kg de filamento</label>
                        <input id="pricePerKg" type="text" inputmode="decimal" class="field-input"
                               wire:model.live.debounce.300ms="pricePerKg">
                        <p class="field-help">Varía según el tipo de filamento.</p>
                        @error('pricePerKg') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            <section class="card" x-data="{ open: false }">
                <div class="flex items-center justify-between">
                    <button type="button" class="flex items-center gap-2 text-base font-semibold" @click="open = ! open">
                        <svg class="size-4 transition" :class="open && 'rotate-90'" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M7 4l6 6-6 6V4z"/></svg>
                        Tarifas y márgenes
                    </button>
                    <span class="text-xs text-slate-500" x-show="! open">
                        kWh {{ money(parse_number($kwhPrice), 2) }} · Amort. {{ num(parse_number($amortizationPct)) }}% · Otros {{ num(parse_number($otherPct)) }}% · Utilidad {{ num(parse_number($profitPct)) }}%
                    </span>
                </div>
                <div x-show="open" x-cloak class="mt-4">
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label class="field-label" for="kwhPrice">Valor del kWh</label>
                            <input id="kwhPrice" type="text" inputmode="decimal" class="field-input" wire:model.live.debounce.300ms="kwhPrice">
                            @error('kwhPrice') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="field-label" for="amortizationPct">Amortización y mantención (%)</label>
                            <input id="amortizationPct" type="text" inputmode="decimal" class="field-input" wire:model.live.debounce.300ms="amortizationPct">
                            @error('amortizationPct') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="field-label" for="otherPct">Otras variables (%)</label>
                            <input id="otherPct" type="text" inputmode="decimal" class="field-input" wire:model.live.debounce.300ms="otherPct">
                            @error('otherPct') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="field-label" for="profitPct">Utilidad (%)</label>
                            <input id="profitPct" type="text" inputmode="decimal" class="field-input" wire:model.live.debounce.300ms="profitPct">
                            <p class="field-help">Subila si la pieza es riesgosa (muchas horas de impresión, etc.).</p>
                            @error('profitPct') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <button type="button" class="mt-4 text-sm text-brand-600 hover:underline" wire:click="resetParameters">
                        Volver a los valores de Configuración
                    </button>
                </div>
            </section>
        </div>

        {{-- Columna de resultado --}}
        <div class="lg:col-span-2">
            <div class="space-y-6 lg:sticky lg:top-6">
                <section class="card">
                    <h2 class="mb-4 text-base font-semibold">Resultado</h2>

                    @if ($result)
                        <dl class="space-y-2 text-sm">
                            <div class="flex justify-between text-slate-500">
                                <dt>Energía ({{ num($input->minutes / 60 * $input->powerKw, 2) }} kWh)</dt>
                                <dd class="tabular-nums">{{ money($result->energyCost) }}</dd>
                            </div>
                            <div class="flex justify-between text-slate-500">
                                <dt>Material ({{ num($input->weightGrams, 2) }} g)</dt>
                                <dd class="tabular-nums">{{ money($result->materialCost) }}</dd>
                            </div>
                            <div class="flex justify-between border-t border-slate-100 pt-2">
                                <dt>Costo de impresión</dt>
                                <dd class="tabular-nums font-medium">{{ money($result->baseCost) }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt>+ Amortización/mantención ({{ num($input->amortizationPct) }}%)</dt>
                                <dd class="tabular-nums font-medium">{{ money($result->withAmortization) }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt>+ Otras variables ({{ num($input->otherPct) }}%)</dt>
                                <dd class="tabular-nums font-medium">{{ money($result->withOther) }}</dd>
                            </div>
                            <div class="flex justify-between text-slate-500">
                                <dt>Ganancia (utilidad {{ num($input->profitPct) }}%)</dt>
                                <dd class="tabular-nums">{{ money($result->finalPrice - $result->withOther) }}</dd>
                            </div>
                        </dl>

                        <div class="mt-5 rounded-lg bg-brand-600 px-4 py-4 text-white">
                            <div class="text-xs uppercase tracking-wide text-white/80">Precio final</div>
                            <div class="text-3xl font-semibold tabular-nums">{{ money($result->finalPrice) }}</div>
                            <div class="mt-1 text-xs text-white/80">Costo total sin utilidad: {{ money($result->withOther) }}</div>
                        </div>
                    @else
                        <p class="rounded-md bg-slate-50 px-4 py-8 text-center text-sm text-slate-500">
                            Completá el peso, el tiempo, el consumo y el precio del filamento para ver el costo.
                        </p>
                    @endif
                </section>

                <form wire:submit="save" class="card space-y-4">
                    <h2 class="text-base font-semibold">Guardar cotización</h2>
                    <div>
                        <label class="field-label" for="partName">Nombre de la pieza</label>
                        <input id="partName" type="text" class="field-input" wire:model="partName" placeholder="Soporte de auriculares">
                        @error('partName') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="field-label" for="client">Cliente <span class="font-normal text-slate-400">(opcional)</span></label>
                        <input id="client" type="text" class="field-input" wire:model="client">
                        @error('client') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="field-label" for="notes">Notas <span class="font-normal text-slate-400">(opcional)</span></label>
                        <textarea id="notes" rows="2" class="field-input" wire:model="notes"></textarea>
                        @error('notes') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" class="btn-primary w-full" @disabled(! $result)>Guardar en el historial</button>
                </form>
            </div>
        </div>
    </div>
</div>
