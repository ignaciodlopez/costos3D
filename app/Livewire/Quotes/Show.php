<?php

namespace App\Livewire\Quotes;

use App\Models\Quote;
use App\Services\FileSaver;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Cotización · Costos3D')]
class Show extends Component
{
    public Quote $quote;

    public function exportPdf(bool $detailed = false)
    {
        $pdf = Pdf::loadView('pdf.quote', ['quote' => $this->quote, 'detailed' => $detailed])
            ->setPaper('a4')
            ->output();

        $filename = sprintf(
            'cotizacion-%s-%s%s.pdf',
            str_pad($this->quote->id, 4, '0', STR_PAD_LEFT),
            Str::slug($this->quote->part_name) ?: 'pieza',
            $detailed ? '-detalle' : ''
        );

        $result = app(FileSaver::class)->save($filename, $pdf, 'PDF', ['pdf']);

        if (is_string($result)) {
            session()->flash('status', 'PDF guardado en '.$result);
            $this->redirectRoute('quotes.show', ['quote' => $this->quote], navigate: true);

            return null;
        }

        return $result;
    }

    public function delete(): void
    {
        $name = $this->quote->part_name;
        $this->quote->delete();

        session()->flash('status', "Cotización «{$name}» eliminada.");
        $this->redirectRoute('quotes.index', navigate: true);
    }

    public function render()
    {
        return view('livewire.quotes.show');
    }
}
