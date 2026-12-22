<?php

namespace App\Livewire\Quotes;

use App\Models\Quote;
use App\Services\FileSaver;
use App\Services\QuotePdf;
use App\Support\QuoteDraft;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

#[Title('Cotización · Costos3D')]
class Show extends Component
{
    public Quote $quote;

    /** Historial con los filtros y la página desde donde se llegó, para volver al mismo lugar. */
    #[Locked]
    public string $backUrl = '';

    public function mount(Quote $quote): void
    {
        $this->quote = $quote;
        $this->backUrl = $this->historyUrl();
    }

    /** Vuelve al historial como estaba (búsqueda, fechas, página), solo si se venía de ahí. */
    private function historyUrl(): string
    {
        $index = route('quotes.index');
        $previous = url()->previous($index);

        $sameHost = parse_url($previous, PHP_URL_HOST) === parse_url($index, PHP_URL_HOST);
        $samePath = parse_url($previous, PHP_URL_PATH) === parse_url($index, PHP_URL_PATH);

        return $sameHost && $samePath ? $previous : $index;
    }

    public function exportPdf(bool $detailed = false): ?StreamedResponse
    {
        try {
            $pdf = app(QuotePdf::class);
            $result = app(FileSaver::class)->save(
                $pdf->filename($this->quote, $detailed),
                $pdf->render($this->quote, $detailed),
                'PDF',
                ['pdf'],
            );
        } catch (Throwable $e) {
            Log::error('No se pudo generar el PDF de una cotización.', ['exception' => $e::class]);
            $this->dispatch('notify', message: 'No se pudo generar el PDF. Probá de nuevo.', type: 'error');

            return null;
        }

        if (is_string($result)) {
            $this->dispatch('notify', message: 'PDF guardado en '.$result);

            return null;
        }

        return $result;
    }

    /** Abre la calculadora con esta pieza y los precios de hoy. La cotización original no se toca. */
    public function requote(): void
    {
        QuoteDraft::put(QuoteDraft::fromQuote($this->quote));

        $this->redirectRoute('calculator', navigate: true);
    }

    public function delete(): void
    {
        $this->quote->delete();

        session()->flash('status', "Cotización N° {$this->quote->number()} eliminada.");
        $this->redirect($this->backUrl, navigate: true);
    }

    public function render(): View
    {
        return view('livewire.quotes.show', ['hasDraft' => QuoteDraft::exists()]);
    }
}
