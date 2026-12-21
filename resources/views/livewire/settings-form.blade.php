<div>
    <header class="mb-6">
        <h1 class="text-2xl font-semibold">Configuración</h1>
        <p class="text-sm text-slate-500">Valores por defecto para las nuevas cotizaciones. Las cotizaciones ya guardadas no cambian.</p>
    </header>

    <form wire:submit="save" class="space-y-6">
        <section class="card">
            <h2 class="mb-4 text-base font-semibold">Costos y márgenes</h2>
            <div class="grid gap-5 md:grid-cols-2">
                <div>
                    <label class="field-label" for="kwh_price">Valor del kWh</label>
                    <input id="kwh_price" type="text" inputmode="decimal" class="field-input" wire:model="kwh_price">
                    <p class="field-help">El valor de tu país o ciudad. Aparece en la boleta de la luz o en la página de la distribuidora.</p>
                    @error('kwh_price') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="field-label" for="amortization_pct">Amortización y mantención (%)</label>
                    <input id="amortization_pct" type="text" inputmode="decimal" class="field-input" wire:model="amortization_pct">
                    <p class="field-help">Desgaste de la máquina en cada impresión y reemplazo de piezas a futuro.</p>
                    @error('amortization_pct') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="field-label" for="other_pct">Otras variables (%)</label>
                    <input id="other_pct" type="text" inputmode="decimal" class="field-input" wire:model="other_pct">
                    <p class="field-help">Post-producción: retiro de soportes, lijado, ajuste de materiales, cambio de filamento, etc.</p>
                    @error('other_pct') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="field-label" for="profit_pct">Utilidad (%)</label>
                    <input id="profit_pct" type="text" inputmode="decimal" class="field-input" wire:model="profit_pct">
                    <p class="field-help">Ganancia sobre el costo final. Puede subir si la pieza es riesgosa (mucho tiempo de impresión, etc.).</p>
                    @error('profit_pct') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>
            <p class="mt-4 rounded-md bg-slate-50 px-3 py-2 text-xs text-slate-600">
                Los porcentajes se aplican en cadena, igual que en el Excel: la amortización sobre el costo base,
                "otras variables" sobre ese resultado y la utilidad sobre el anterior.
            </p>
        </section>

        <section class="card">
            <h2 class="mb-4 text-base font-semibold">Formato</h2>
            <div class="grid gap-5 md:grid-cols-3">
                <div>
                    <label class="field-label" for="currency_symbol">Símbolo de moneda</label>
                    <input id="currency_symbol" type="text" class="field-input" wire:model="currency_symbol">
                    @error('currency_symbol') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="field-label" for="decimals">Decimales en importes</label>
                    <select id="decimals" class="field-input" wire:model="decimals">
                        @foreach (range(0, 4) as $d)
                            <option value="{{ $d }}">{{ $d }}</option>
                        @endforeach
                    </select>
                    @error('decimals') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="field-label" for="timezone">Zona horaria</label>
                    <select id="timezone" class="field-input" wire:model="timezone">
                        @foreach ($timezones as $tz)
                            <option value="{{ $tz }}">{{ str_replace('_', ' ', $tz) }}</option>
                        @endforeach
                    </select>
                    @error('timezone') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>

        <div class="flex items-center gap-3">
            <button type="submit" class="btn-primary">Guardar</button>
            <button type="button" class="btn-secondary" wire:click="restoreDefaults">Restaurar valores del Excel</button>
        </div>
    </form>
</div>
