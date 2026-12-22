<?php

namespace App\Livewire;

use App\Livewire\Concerns\ManagesCatalog;
use App\Livewire\Forms\PrinterForm;
use App\Models\Printer;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Impresoras · Costos3D')]
class PrinterManager extends Component
{
    use ManagesCatalog;

    public PrinterForm $form;

    public function edit(Printer $printer): void
    {
        $this->resetValidation();
        $this->form->edit($printer);
        $this->showForm = true;
    }

    public function save(): void
    {
        $isNew = $this->form->printer === null;
        $printer = $this->form->save();

        $this->finish($isNew ? "Impresora «{$printer->name}» agregada." : "Cambios de «{$printer->name}» guardados.");
    }

    public function toggle(Printer $printer): void
    {
        $printer->update(['active' => ! $printer->active]);

        $this->dispatch('notify', message: $printer->active
            ? "«{$printer->name}» activada: aparece en la calculadora."
            : "«{$printer->name}» desactivada: ya no aparece en la calculadora.");
    }

    public function delete(Printer $printer): void
    {
        $printer->delete();

        $this->finish("Impresora «{$printer->name}» eliminada. Las cotizaciones guardadas conservan sus datos.");
    }

    public function render(): View
    {
        return view('livewire.printer-manager', [
            'printers' => Printer::query()->withCount('quotes')->orderByDesc('active')->orderBy('name')->get(),
        ]);
    }
}
