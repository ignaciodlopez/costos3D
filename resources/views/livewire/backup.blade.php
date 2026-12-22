<div>
    <x-page-header title="Configuración" description="Tarifas, recargos y formato por defecto, y la copia de seguridad de tus datos."/>
    <x-settings-tabs current="backup"/>

    <div class="panel divide-y divide-line">
        <section class="p-4" aria-labelledby="sec-exportar">
            <h2 id="sec-exportar" class="section-title mb-1">Exportar una copia</h2>
            <p class="mb-3 max-w-prose text-ink-soft">
                Guarda en un archivo <span class="font-mono text-xs">.sqlite</span> todas tus cotizaciones, impresoras, filamentos y la configuración.
                Guardalo en otra carpeta, un pendrive o la nube.
            </p>
            <button type="button" class="btn-primary" wire:click="export" wire:loading.attr="disabled" wire:target="export">
                <span wire:loading.remove wire:target="export">Exportar copia…</span>
                <span wire:loading wire:target="export">Exportando…</span>
            </button>
        </section>

        <section class="p-4" aria-labelledby="sec-restaurar" x-data="{ submitted: false }">
            <h2 id="sec-restaurar" class="section-title mb-1">Restaurar desde una copia</h2>
            <div class="alert-warning mb-3 max-w-prose">
                <x-icon name="alert" class="mt-0.5"/>
                <p>Restaurar <strong>reemplaza todos los datos actuales</strong> por los de la copia. Si no estás seguro, exportá una copia primero.</p>
            </div>

            <div class="max-w-prose">
                <label for="backup-file" class="label">Archivo de copia</label>
                <input id="backup-file" name="file" type="file" accept=".sqlite,.db" wire:model="file"
                       @error('file') aria-describedby="backup-file-error" aria-invalid="true" @enderror
                       class="block w-full text-ink-soft file:mr-3 file:h-9 file:rounded-md file:border file:border-line-strong file:bg-surface file:px-4 file:font-medium file:text-ink hover:file:bg-subtle">
                <p wire:loading wire:target="file" class="hint">Cargando archivo…</p>
                @error('file')
                    <p id="backup-file-error" class="error-text"><x-icon name="alert" class="mt-px size-3.5"/>{{ $message }}</p>
                @enderror
            </div>

            <div class="mt-4">
                @if ($file)
                    <x-confirm class="btn-danger" action="restore()" confirm="Reemplazar todos los datos"
                               title="¿Reemplazar todos los datos?"
                               :message="'Se reemplazan los datos actuales ('.$current['quotes'].' cotizaciones, '.$current['printers'].' impresoras, '.$current['filaments'].' filamentos y la configuración) por los de «'.$file->getClientOriginalName().'».'
                                    .PHP_EOL.PHP_EOL.'También se descarta la cotización sin guardar que tengas en pantalla. Esto no se puede deshacer.'">
                        Restaurar copia…
                    </x-confirm>
                @else
                    <button type="button" class="btn-danger" disabled aria-describedby="restore-reason">Restaurar copia…</button>
                    <p id="restore-reason" class="hint">Elegí primero un archivo de copia.</p>
                @endif
            </div>
        </section>
    </div>
</div>
