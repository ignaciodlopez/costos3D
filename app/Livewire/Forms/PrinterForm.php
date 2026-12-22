<?php

namespace App\Livewire\Forms;

use App\Models\Printer;
use App\Rules\DecimalNumber;
use App\Support\Decimal;
use Illuminate\Validation\Rule;
use Livewire\Form;

class PrinterForm extends Form
{
    public ?Printer $printer = null;

    public string $name = '';

    public string $power_kw = '';

    public bool $active = true;

    /** @return array<string, array<int, mixed>> */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('printers', 'name')->ignore($this->printer?->id)],
            'power_kw' => ['required', new DecimalNumber(min: 0, max: 100)],
            'active' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    protected function messages(): array
    {
        return ['name.unique' => 'Ya tenés una impresora con ese nombre.'];
    }

    public function edit(Printer $printer): void
    {
        $this->printer = $printer;
        $this->name = $printer->name;
        $this->power_kw = Decimal::forInput($printer->power_kw, 4);
        $this->active = $printer->active;
    }

    public function save(): Printer
    {
        $this->validate();

        $attributes = [
            'name' => trim($this->name),
            'power_kw' => (string) Decimal::of($this->power_kw),
            'active' => $this->active,
        ];

        $printer = $this->printer ?? new Printer;
        $printer->fill($attributes)->save();

        $this->reset();

        return $printer;
    }
}
