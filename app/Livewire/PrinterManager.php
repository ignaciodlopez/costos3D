<?php

namespace App\Livewire;

use App\Models\Printer;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Impresoras · Costos3D')]
class PrinterManager extends Component
{
    public ?int $editingId = null;

    public string $name = '';

    public $power_kw = '';

    public bool $active = true;

    public bool $showForm = false;

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(Printer $printer): void
    {
        $this->resetValidation();
        $this->editingId = $printer->id;
        $this->name = $printer->name;
        $this->power_kw = (string) $printer->power_kw;
        $this->active = $printer->active;
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->power_kw = str_replace(',', '.', (string) $this->power_kw);

        $data = $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'power_kw' => ['required', 'numeric', 'min:0', 'max:100'],
            'active' => ['boolean'],
        ]);

        $this->editingId
            ? Printer::query()->findOrFail($this->editingId)->update($data)
            : Printer::query()->create($data);

        session()->flash('status', $this->editingId ? 'Impresora actualizada.' : 'Impresora creada.');
        $this->redirectRoute('printers', navigate: true);
    }

    public function toggle(Printer $printer): void
    {
        $printer->update(['active' => ! $printer->active]);
    }

    public function delete(Printer $printer): void
    {
        $printer->delete();
        session()->flash('status', 'Impresora eliminada. Las cotizaciones guardadas conservan sus datos.');
        $this->redirectRoute('printers', navigate: true);
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->reset('editingId', 'name', 'power_kw', 'active', 'showForm');
    }

    public function render()
    {
        return view('livewire.printer-manager', [
            'printers' => Printer::query()->withCount('quotes')->orderByDesc('active')->orderBy('name')->get(),
        ]);
    }
}
