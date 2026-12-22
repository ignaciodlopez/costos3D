<?php

namespace App\Livewire\Forms;

use App\Models\Filament;
use App\Rules\DecimalNumber;
use App\Support\Decimal;
use Illuminate\Validation\Rule;
use Livewire\Form;

class FilamentForm extends Form
{
    public ?Filament $filament = null;

    public string $name = '';

    public string $type = 'PLA';

    public string $brand = '';

    public string $price_per_kg = '';

    public bool $active = true;

    /** @return array<string, array<int, mixed>> */
    protected function rules(): array
    {
        return [
            // Mismo nombre y marca = el mismo filamento cargado dos veces.
            'name' => ['required', 'string', 'max:100', Rule::unique('filaments', 'name')
                ->where(fn ($query) => $query->where('brand', trim($this->brand) ?: null))
                ->ignore($this->filament?->id)],
            'type' => ['nullable', 'string', 'max:30'],
            'brand' => ['nullable', 'string', 'max:60'],
            'price_per_kg' => ['required', DecimalNumber::nonNegative()],
            'active' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    protected function messages(): array
    {
        return ['name.unique' => 'Ya tenés un filamento con ese nombre y esa marca.'];
    }

    public function edit(Filament $filament): void
    {
        $this->filament = $filament;
        $this->name = $filament->name;
        $this->type = (string) $filament->type;
        $this->brand = (string) $filament->brand;
        $this->price_per_kg = Decimal::forInput($filament->price_per_kg, 2);
        $this->active = $filament->active;
    }

    public function save(): Filament
    {
        $this->validate();

        $attributes = [
            'name' => trim($this->name),
            'type' => trim($this->type) ?: null,
            'brand' => trim($this->brand) ?: null,
            'price_per_kg' => (string) Decimal::of($this->price_per_kg),
            'active' => $this->active,
        ];

        $filament = $this->filament ?? new Filament;
        $filament->fill($attributes)->save();

        $this->reset();

        return $filament;
    }
}
