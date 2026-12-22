@if ($paginator->hasPages())
    <nav aria-label="Paginación" class="mt-4 flex flex-wrap items-center justify-between gap-3">
        <p class="text-ink-soft">Mostrando {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} de {{ $paginator->total() }}</p>
        <div class="flex gap-2">
            <button type="button" class="btn-secondary btn-sm" wire:click="previousPage" x-on:click="$el.closest('main').scrollTo(0, 0)"
                    @disabled($paginator->onFirstPage())>Anterior</button>
            <button type="button" class="btn-secondary btn-sm" wire:click="nextPage" x-on:click="$el.closest('main').scrollTo(0, 0)"
                    @disabled(! $paginator->hasMorePages())>Siguiente</button>
        </div>
    </nav>
@endif
