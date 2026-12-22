{{-- dirty: hay cambios sin guardar (se avisa antes de salir). Ctrl+S guarda. --}}
<div>
    <x-page-header title="Configuración" description="Tarifas, recargos y formato por defecto, y la copia de seguridad de tus datos."/>
    <x-settings-tabs current="settings"/>

    <form wire:submit="save" aria-label="Tarifas y formato"
          x-data="{ submitted: false, dirty: false }"
          x-on:submit="submitted = true" x-on:input="dirty = true" x-on:change="dirty = true"
          x-on:saved.window="dirty = false"
          x-on:keydown.ctrl.s.window.prevent="submitted = true; $wire.save()"
          x-bind:data-unsaved="dirty">
        <div class="panel divide-y divide-line">
            <section class="p-4" aria-labelledby="sec-tarifas">
                <h2 id="sec-tarifas" class="section-title mb-1">Tarifa y recargos</h2>
                <p class="mb-3 max-w-prose text-ink-soft">
                    Son los valores con los que arranca cada cotización nueva. En la cotización los podés ajustar para esa pieza.
                    Los recargos se aplican uno sobre otro, como en el Excel: amortización sobre el costo base, otras variables sobre ese resultado y la utilidad sobre el anterior.
                </p>
                <div class="grid gap-4 @2xl:grid-cols-2">
                    <x-field name="kwh_price" label="Tarifa eléctrica" prefix="$" :interpret="$kwh_price"
                             wire:model.live.debounce.400ms="kwh_price" inputmode="decimal"
                             hint="Precio de cada kWh. Figura en la boleta de la luz."/>
                    <x-field name="amortization_pct" label="Amortización y mantención" suffix="%" :interpret="$amortization_pct"
                             wire:model.live.debounce.400ms="amortization_pct" inputmode="decimal"
                             hint="Recargo sobre el costo por desgaste de la máquina y repuestos."/>
                    <x-field name="other_pct" label="Otras variables" suffix="%" :interpret="$other_pct"
                             wire:model.live.debounce.400ms="other_pct" inputmode="decimal"
                             hint="Recargo por post-producción: retirar soportes, lijar, cambiar filamento."/>
                    <x-field name="profit_pct" label="Utilidad (recargo sobre el costo)" suffix="%" :interpret="$profit_pct"
                             wire:model.live.debounce.400ms="profit_pct" inputmode="decimal"
                             hint="Es un recargo sobre el costo, no un margen sobre la venta: 100 % de recargo equivale a 50 % de margen."/>
                </div>
            </section>

            <section class="p-4" aria-labelledby="sec-formato">
                <h2 id="sec-formato" class="section-title mb-3">Formato</h2>
                <div class="grid gap-4 @2xl:grid-cols-3">
                    <x-field name="currency_symbol" label="Símbolo de moneda" wire:model.live.debounce.300ms="currency_symbol" maxlength="5"/>
                    <x-field name="decimals" as="select" label="Decimales en los importes" wire:model.live="decimals">
                        @foreach (range(0, 4) as $d)
                            <option value="{{ $d }}">{{ $d }}</option>
                        @endforeach
                    </x-field>
                    <x-field name="timezone" as="select" label="Zona horaria" wire:model="timezone"
                             hint="Se usa para mostrar la fecha y la hora de las cotizaciones.">
                        @foreach ($timezones as $tz)
                            <option value="{{ $tz }}">{{ str_replace('_', ' ', $tz) }}</option>
                        @endforeach
                    </x-field>
                </div>
                <p class="mt-3 text-ink-soft">Así se verá un importe: <strong class="font-semibold tabular-nums text-ink">{{ $example }}</strong></p>
            </section>
        </div>

        <div class="mt-4 flex flex-wrap items-center gap-3">
            <button type="submit" class="btn-primary" wire:loading.attr="disabled" wire:target="save">
                <span wire:loading.remove wire:target="save">Guardar cambios</span>
                <span wire:loading wire:target="save">Guardando…</span>
                <span class="kbd opacity-90" aria-hidden="true" wire:loading.remove wire:target="save">Ctrl+S</span>
            </button>
            <button type="button" class="btn-secondary" wire:click="restoreDefaults" x-on:click="dirty = true">Cargar valores del Excel</button>
            <p class="text-ink-soft" x-show="dirty" x-cloak role="status">Hay cambios sin guardar.</p>
        </div>
    </form>
</div>
