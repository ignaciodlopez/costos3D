<?php

namespace App\Livewire;

use App\Models\Filament;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Filamentos · Costos3D')]
class FilamentManager extends Component
{
    public const TYPES = ['PLA', 'PLA+', 'PETG', 'ABS', 'ASA', 'TPU', 'Nylon', 'PC', 'Otro'];

    public ?int $editingId = null;

    public string $name = '';

    public ?string $type = 'PLA';

    public ?string $brand = '';

    public $price_per_kg = '';

    public bool $active = true;

    public bool $showForm = false;

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(Filament $filament): void
    {
        $this->resetValidation();
        $this->editingId = $filament->id;
        $this->name = $filament->name;
        $this->type = $filament->type;
        $this->brand = $filament->brand;
        $this->price_per_kg = (string) $filament->price_per_kg;
        $this->active = $filament->active;
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->price_per_kg = str_replace(',', '.', (string) $this->price_per_kg);

        $data = $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'type' => ['nullable', 'string', 'max:30'],
            'brand' => ['nullable', 'string', 'max:60'],
            'price_per_kg' => ['required', 'numeric', 'min:0'],
            'active' => ['boolean'],
        ]);

        $data['brand'] = $data['brand'] ?: null;

        $this->editingId
            ? Filament::query()->findOrFail($this->editingId)->update($data)
            : Filament::query()->create($data);

        session()->flash('status', $this->editingId ? 'Filamento actualizado.' : 'Filamento creado.');
        $this->redirectRoute('filaments', navigate: true);
    }

    public function toggle(Filament $filament): void
    {
        $filament->update(['active' => ! $filament->active]);
    }

    public function delete(Filament $filament): void
    {
        $filament->delete();
        session()->flash('status', 'Filamento eliminado. Las cotizaciones guardadas conservan sus datos.');
        $this->redirectRoute('filaments', navigate: true);
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->reset('editingId', 'name', 'type', 'brand', 'price_per_kg', 'active', 'showForm');
    }

    public function render()
    {
        return view('livewire.filament-manager', [
            'filaments' => Filament::query()->withCount('quotes')->orderByDesc('active')->orderBy('name')->get(),
            'types' => self::TYPES,
        ]);
    }
}
