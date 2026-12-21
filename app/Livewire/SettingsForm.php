<?php

namespace App\Livewire;

use App\Models\Setting;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Configuración · Costos3D')]
class SettingsForm extends Component
{
    public $kwh_price;

    public $amortization_pct;

    public $other_pct;

    public $profit_pct;

    public $currency_symbol;

    public $decimals;

    public $timezone;

    public function mount(): void
    {
        foreach (Setting::allValues() as $key => $value) {
            if (property_exists($this, $key)) {
                $this->{$key} = $value;
            }
        }
    }

    protected function rules(): array
    {
        return [
            'kwh_price' => ['required', 'numeric', 'min:0'],
            'amortization_pct' => ['required', 'numeric', 'min:0', 'max:1000'],
            'other_pct' => ['required', 'numeric', 'min:0', 'max:1000'],
            'profit_pct' => ['required', 'numeric', 'min:0', 'max:1000'],
            'currency_symbol' => ['nullable', 'string', 'max:5'],
            'decimals' => ['required', 'integer', 'min:0', 'max:4'],
            'timezone' => ['required', 'timezone'],
        ];
    }

    public function save(): void
    {
        foreach (['kwh_price', 'amortization_pct', 'other_pct', 'profit_pct'] as $field) {
            $this->{$field} = str_replace(',', '.', (string) $this->{$field});
        }

        $data = $this->validate();

        foreach ($data as $key => $value) {
            Setting::set($key, $value === null ? '' : (string) $value);
        }

        session()->flash('status', 'Configuración guardada.');
        $this->redirectRoute('settings', navigate: true);
    }

    public function restoreDefaults(): void
    {
        foreach (['kwh_price', 'amortization_pct', 'other_pct', 'profit_pct'] as $key) {
            $this->{$key} = Setting::DEFAULTS[$key];
        }
    }

    public function render()
    {
        $timezones = collect(\DateTimeZone::listIdentifiers(\DateTimeZone::AMERICA | \DateTimeZone::EUROPE | \DateTimeZone::UTC));

        return view('livewire.settings-form', ['timezones' => $timezones]);
    }
}
