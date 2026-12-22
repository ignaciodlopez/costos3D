{{-- "submitted" lo leen los campos para mostrar todos sus errores al intentar guardar. Ctrl+S guarda desde cualquier campo. --}}
<div x-data="{ submitted: false, showRates: false, showExtra: @js(filled($client) || filled($notes)) }"
     x-on:keydown.ctrl.s.window.prevent="submitted = true; $wire.save()">
    <x-page-header :title="$fromQuote ? 'Recotizar pieza' : 'Nueva cotización'"
                   description="Cargá lo que muestra el slicer. El precio se calcula mientras escribís.">
        <x-slot:meta>
            @if ($hasDraft)
                <p class="mt-2 flex flex-wrap items-center gap-2 text-xs text-ink-soft">
                    <span class="badge-warning">Borrador sin guardar</span>
                    Se conserva si cambiás de pantalla.
                </p>
            @endif
        </x-slot:meta>
        <x-slot:actions>
            @if ($hasDraft)
                <x-confirm class="btn-secondary" action="newQuote()" confirm="Descartar borrador"
                           title="¿Descartar este borrador?"
                           message="Se borran los datos cargados de la pieza y los ajustes de esta cotización. Las cotizaciones guardadas no se tocan.">
                    Empezar de nuevo
                </x-confirm>
            @endif
        </x-slot:actions>
    </x-page-header>

    {{-- Con ventana angosta el resultado queda debajo del formulario: esta barra mantiene el precio a la vista. --}}
    <div class="sticky top-0 z-10 -mx-6 mb-4 flex items-center justify-between gap-3 border-b border-line bg-canvas px-6 py-2 @3xl:hidden">
        @if ($result)
            <p>Precio de venta <strong class="text-lg font-semibold tabular-nums text-brand-700">{{ money($result->finalPrice) }}</strong></p>
        @else
            <p class="text-ink-soft">Todavía no hay un precio</p>
        @endif
        <a href="#sec-resultado" class="link">Ver resultado y guardar</a>
    </div>

    @if ($fromQuote)
        <div class="alert-info mb-4">
            <x-icon name="info" class="mt-0.5"/>
            <p>Partís de la cotización N° {{ $fromQuote }} con los precios de hoy. La original no cambia.</p>
        </div>
    @endif

    <div class="grid items-start gap-6 @3xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
        {{-- Lo que se completa siempre (pieza, impresora, filamento) está a la vista; los valores que casi nunca cambian quedan plegados. --}}
        <div class="panel space-y-6 p-5">
            <section aria-labelledby="sec-pieza">
                <h2 id="sec-pieza" class="section-title mb-3">Pieza</h2>
                <div class="grid gap-4 @lg:grid-cols-2">
                    <x-field name="partName" label="Nombre de la pieza" class="@lg:col-span-2"
                             wire:model.live.debounce.400ms="partName" placeholder="Ej.: Soporte de auriculares" maxlength="150"/>
                    <x-field name="weightGrams" label="Peso" suffix="g" :interpret="$weightGrams"
                             wire:model.live.debounce.300ms="weightGrams" inputmode="decimal"/>
                    <fieldset>
                        <legend class="label">Tiempo de impresión</legend>
                        <div class="grid grid-cols-2 gap-3">
                            <x-field name="hours" label="Horas" hide-label suffix="h" :interpret="$hours"
                                     wire:model.live.debounce.300ms="hours" inputmode="numeric"/>
                            <x-field name="mins" label="Minutos" hide-label suffix="min" :interpret="$mins"
                                     wire:model.live.debounce.300ms="mins" inputmode="numeric"/>
                        </div>
                        @if ($input && is_numeric($mins) && (int) $mins >= 60)
                            <p class="hint">Equivale a {{ \App\Models\Quote::formatDuration((int) $input->minutes->toInt()) }}.</p>
                        @endif
                    </fieldset>
                </div>
            </section>

            <section aria-labelledby="sec-perfiles">
                <h2 id="sec-perfiles" class="section-title mb-3">Impresora y filamento</h2>
                <div class="grid gap-4 @lg:grid-cols-2">
                    <div class="space-y-4">
                        <x-field name="printerId" as="select" label="Impresora" wire:model.live="printerId">
                            <option value="">Manual (sin perfil)</option>
                            @foreach ($printers as $printer)
                                <option value="{{ $printer->id }}">{{ $printer->name }}{{ $printer->active ? '' : ' (inactiva)' }}</option>
                            @endforeach
                        </x-field>
                        @unless ($printerId)
                            <x-field name="powerKw" label="Potencia al imprimir" suffix="kW" :interpret="$powerKw"
                                     wire:model.live.debounce.300ms="powerKw" inputmode="decimal"
                                     hint="Figura en la fuente de poder de la impresora."/>
                        @endunless
                    </div>
                    <div class="space-y-4">
                        <x-field name="filamentId" as="select" label="Filamento" wire:model.live="filamentId">
                            <option value="">Manual (sin perfil)</option>
                            @foreach ($filaments as $filament)
                                <option value="{{ $filament->id }}">{{ $filament->label() }}{{ $filament->type ? ' · '.$filament->type : '' }}{{ $filament->active ? '' : ' (inactivo)' }}</option>
                            @endforeach
                        </x-field>
                        @unless ($filamentId)
                            <x-field name="pricePerKg" label="Precio del filamento" prefix="$" :interpret="$pricePerKg"
                                     wire:model.live.debounce.300ms="pricePerKg" inputmode="decimal" hint="Por kilo."/>
                        @endunless
                    </div>
                </div>
                @if ($printers->isEmpty() || $filaments->isEmpty())
                    <p class="hint">
                        Cargá
                        @if ($printers->isEmpty())<a href="{{ route('printers') }}" wire:navigate class="link">una impresora</a>@endif
                        @if ($printers->isEmpty() && $filaments->isEmpty()) y @endif
                        @if ($filaments->isEmpty())<a href="{{ route('filaments') }}" wire:navigate class="link">un filamento</a>@endif
                        para no escribir estos valores cada vez.
                    </p>
                @endif
            </section>

            @php
                // Campos plegados: solo los que vienen de un perfil o de Configuración (los manuales ya están arriba).
                $rateFields = array_values(array_filter([
                    $printerId ? 'powerKw' : null,
                    $filamentId ? 'pricePerKg' : null,
                    'kwhPrice', 'amortizationPct', 'otherPct', 'profitPct',
                ]));
                $ratesHaveError = $errors->hasAny($rateFields);
                $modifiedCount = count(array_filter($rateFields, fn ($field) => $modified[$field]));
                $extraHasError = $errors->hasAny(['client', 'notes']);
            @endphp

            <div class="space-y-3 border-t border-line pt-4">
                <div>
                    <h2 class="m-0">
                        <button type="button" class="flex w-full items-center gap-2 rounded-sm text-left font-medium text-ink hover:text-brand-700"
                                x-on:click="showRates = ! showRates" x-bind:aria-expanded="(showRates || @js($ratesHaveError)).toString()" aria-controls="rates-panel">
                            <x-icon name="chevron" class="transition-transform motion-reduce:transition-none" x-bind:class="(showRates || @js($ratesHaveError)) && 'rotate-90'"/>
                            Ajustar valores para esta cotización
                            @if ($modifiedCount > 0)
                                <span class="badge-warning">{{ $modifiedCount }} {{ $modifiedCount === 1 ? 'modificado' : 'modificados' }}</span>
                            @endif
                        </button>
                    </h2>
                    <p class="mt-1 pl-6 text-xs text-ink-soft" x-show="! (showRates || @js($ratesHaveError))">
                        @if ($printerId)Potencia {{ num($powerKw, 3) }} kW · @endif
                        @if ($filamentId)Filamento {{ money($pricePerKg === '' ? null : $pricePerKg) }}/kg · @endif
                        Tarifa {{ money($kwhPrice === '' ? null : $kwhPrice, 2) }}/kWh ·
                        amortización {{ num($amortizationPct) }} % · otras variables {{ num($otherPct) }} % · utilidad {{ num($profitPct) }} %
                    </p>
                    <div id="rates-panel" x-show="showRates || @js($ratesHaveError)" x-cloak class="mt-3 pl-6">
                        <div class="grid gap-4 @lg:grid-cols-2">
                            @if ($printerId)
                                <x-field name="powerKw" label="Potencia al imprimir" suffix="kW" :interpret="$powerKw"
                                         wire:model.live.debounce.300ms="powerKw" inputmode="decimal"
                                         :state="$modified['powerKw'] ? 'modified' : null"
                                         :reference="$this->referenceLabel('powerKw')" restore="restoreField('powerKw')"/>
                            @endif
                            @if ($filamentId)
                                <x-field name="pricePerKg" label="Precio del filamento por kg" prefix="$" :interpret="$pricePerKg"
                                         wire:model.live.debounce.300ms="pricePerKg" inputmode="decimal"
                                         :state="$modified['pricePerKg'] ? 'modified' : null"
                                         :reference="$this->referenceLabel('pricePerKg')" restore="restoreField('pricePerKg')"/>
                            @endif
                            <x-field name="kwhPrice" label="Tarifa eléctrica por kWh" prefix="$" :interpret="$kwhPrice"
                                     wire:model.live.debounce.300ms="kwhPrice" inputmode="decimal"
                                     :state="$modified['kwhPrice'] ? 'modified' : null"
                                     :reference="$this->referenceLabel('kwhPrice')" restore="restoreField('kwhPrice')"/>
                            <x-field name="amortizationPct" label="Amortización y mantención" suffix="%" :interpret="$amortizationPct"
                                     wire:model.live.debounce.300ms="amortizationPct" inputmode="decimal"
                                     :state="$modified['amortizationPct'] ? 'modified' : null"
                                     :reference="$this->referenceLabel('amortizationPct')" restore="restoreField('amortizationPct')"/>
                            <x-field name="otherPct" label="Otras variables" suffix="%" :interpret="$otherPct"
                                     wire:model.live.debounce.300ms="otherPct" inputmode="decimal"
                                     :state="$modified['otherPct'] ? 'modified' : null"
                                     :reference="$this->referenceLabel('otherPct')" restore="restoreField('otherPct')"/>
                            <x-field name="profitPct" label="Utilidad sobre el costo" suffix="%" :interpret="$profitPct"
                                     wire:model.live.debounce.300ms="profitPct" inputmode="decimal"
                                     :state="$modified['profitPct'] ? 'modified' : null"
                                     :reference="$this->referenceLabel('profitPct')" restore="restoreField('profitPct')"
                                     hint="Recargo sobre el costo, no margen sobre la venta: 100 % de recargo equivale a 50 % de margen."/>
                        </div>
                        <p class="mt-3 text-xs text-ink-soft">
                            Los valores de siempre se cambian en <a href="{{ route('settings') }}" wire:navigate class="link">Configuración</a>.
                        </p>
                    </div>
                </div>

                <div>
                    <h2 class="m-0">
                        <button type="button" class="flex w-full items-center gap-2 rounded-sm text-left font-medium text-ink hover:text-brand-700"
                                x-on:click="showExtra = ! showExtra" x-bind:aria-expanded="(showExtra || @js($extraHasError)).toString()" aria-controls="extra-panel">
                            <x-icon name="chevron" class="transition-transform motion-reduce:transition-none" x-bind:class="(showExtra || @js($extraHasError)) && 'rotate-90'"/>
                            Cliente y notas <span class="font-normal text-ink-soft">(opcional)</span>
                        </button>
                    </h2>
                    @if (filled($client) || filled($notes))
                        <p class="mt-1 truncate pl-6 text-xs text-ink-soft" x-show="! (showExtra || @js($extraHasError))">
                            {{ filled($client) ? $client : 'Con notas' }}{{ filled($client) && filled($notes) ? ' · con notas' : '' }}
                        </p>
                    @endif
                    <div id="extra-panel" x-show="showExtra || @js($extraHasError)" x-cloak class="mt-3 grid gap-4 pl-6">
                        <x-field name="client" label="Cliente" wire:model.live.debounce.400ms="client" maxlength="150"/>
                        <x-field name="notes" as="textarea" label="Notas" wire:model.live.debounce.400ms="notes" maxlength="2000"/>
                    </div>
                </div>
            </div>
        </div>

        {{-- Resultado y guardado: siempre a la vista. --}}
        <section class="panel p-4 @3xl:sticky @3xl:top-6" aria-labelledby="sec-resultado">
            <h2 id="sec-resultado" class="section-title mb-3">Resultado</h2>

            @if ($result)
                <x-quote-result :input="$input" :result="$result"/>
            @else
                <div class="rounded-md bg-subtle px-4 py-6">
                    <p class="font-medium">Todavía no hay un precio.</p>
                    <p class="mt-1 text-ink-soft">
                        Para calcularlo falta: {{ implode(', ', $missingForResult) }}.
                    </p>
                </div>
            @endif

            <form wire:submit="save" x-on:submit="submitted = true" class="mt-5">
                <button type="submit" class="btn-primary w-full" @disabled($missingForSave !== [])
                        wire:loading.attr="disabled" wire:target="save"
                        @if ($missingForSave !== []) aria-describedby="save-reason" @endif>
                    <span wire:loading.remove wire:target="save">Guardar cotización</span>
                    <span wire:loading wire:target="save">Guardando…</span>
                    <span class="kbd opacity-90" aria-hidden="true" wire:loading.remove wire:target="save">Ctrl+S</span>
                </button>
                @if ($missingForSave !== [])
                    <p id="save-reason" class="hint text-center">Para guardar falta: {{ implode(', ', $missingForSave) }}.</p>
                @endif
            </form>
        </section>
    </div>
</div>
