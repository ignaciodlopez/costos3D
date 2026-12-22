<?php

namespace App\Livewire;

use App\Livewire\Concerns\ManagesCatalog;
use App\Livewire\Forms\FilamentForm;
use App\Models\Filament;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Filamentos · Costos3D')]
class FilamentManager extends Component
{
    use ManagesCatalog;

    public FilamentForm $form;

    public function edit(Filament $filament): void
    {
        $this->resetValidation();
        $this->form->edit($filament);
        $this->showForm = true;
    }

    public function save(): void
    {
        $isNew = $this->form->filament === null;
        $filament = $this->form->save();

        $this->finish($isNew ? "Filamento «{$filament->name}» agregado." : "Cambios de «{$filament->name}» guardados.");
    }

    public function toggle(Filament $filament): void
    {
        $filament->update(['active' => ! $filament->active]);

        $this->dispatch('notify', message: $filament->active
            ? "«{$filament->name}» activado: aparece en la calculadora."
            : "«{$filament->name}» desactivado: ya no aparece en la calculadora.");
    }

    public function delete(Filament $filament): void
    {
        $filament->delete();

        $this->finish("Filamento «{$filament->name}» eliminado. Las cotizaciones guardadas conservan sus datos.");
    }

    public function render(): View
    {
        return view('livewire.filament-manager', [
            'filaments' => Filament::query()->withCount('quotes')->orderByDesc('active')->orderBy('name')->get(),
            'types' => Filament::TYPES,
        ]);
    }
}
