<?php

namespace App\Livewire;

use App\Enums\SettingKey;
use App\Models\Setting;
use App\Rules\DecimalNumber;
use App\Support\Decimal;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Configuración · Costos3D')]
class SettingsForm extends Component
{
    public string $kwh_price = '';

    public string $amortization_pct = '';

    public string $other_pct = '';

    public string $profit_pct = '';

    public string $currency_symbol = '';

    public string $decimals = '0';

    public string $timezone = '';

    /** Campos numéricos: se muestran con coma decimal y se guardan normalizados. */
    private const DECIMAL_FIELDS = ['kwh_price', 'amortization_pct', 'other_pct', 'profit_pct'];

    public function mount(): void
    {
        foreach (self::DECIMAL_FIELDS as $field) {
            $this->{$field} = Decimal::forInput(Setting::get(SettingKey::from($field)), 4);
        }

        $this->currency_symbol = Setting::currencySymbol();
        $this->decimals = (string) Setting::decimals();
        $this->timezone = Setting::timezone();
    }

    /** @return array<string, array<int, mixed>> */
    protected function rules(): array
    {
        return [
            'kwh_price' => ['required', DecimalNumber::nonNegative()],
            'amortization_pct' => ['required', DecimalNumber::nonNegative(1000)],
            'other_pct' => ['required', DecimalNumber::nonNegative(1000)],
            'profit_pct' => ['required', DecimalNumber::nonNegative(1000)],
            'currency_symbol' => ['nullable', 'string', 'max:5'],
            'decimals' => ['required', 'integer', 'min:0', 'max:4'],
            'timezone' => ['required', 'timezone:all_with_bc'],
        ];
    }

    public function save(): void
    {
        $this->validate();

        foreach (self::DECIMAL_FIELDS as $field) {
            Setting::set(SettingKey::from($field), (string) Decimal::of($this->{$field}));
        }

        Setting::set(SettingKey::CurrencySymbol, trim($this->currency_symbol));
        Setting::set(SettingKey::Decimals, $this->decimals);
        Setting::set(SettingKey::Timezone, $this->timezone);
        // Elegida a mano: no se vuelve a detectar del sistema.
        Setting::set(SettingKey::TimezoneLocked, '1');

        // Los campos quedan como están y se normalizan ("1.5" pasa a "1,5").
        foreach (self::DECIMAL_FIELDS as $field) {
            $this->{$field} = Decimal::forInput(Setting::get(SettingKey::from($field)), 4);
        }

        $this->dispatch('saved');
        $this->dispatch('notify', message: 'Configuración guardada. Se aplica a las cotizaciones nuevas; las guardadas no cambian.');
    }

    public function restoreDefaults(): void
    {
        foreach (self::DECIMAL_FIELDS as $field) {
            $this->{$field} = Decimal::forInput(SettingKey::from($field)->default(), 4);
        }
    }

    public function render(): View
    {
        $timezones = \DateTimeZone::listIdentifiers();

        // Si la zona detectada es un alias antiguo (p. ej. America/Buenos_Aires), que igual aparezca.
        if (! in_array($this->timezone, $timezones, true)) {
            array_unshift($timezones, $this->timezone);
        }

        $decimals = (int) $this->decimals;

        return view('livewire.settings-form', [
            'timezones' => $timezones,
            // Vista previa del formato elegido (todavía sin guardar).
            'example' => trim(trim($this->currency_symbol).' '.Decimal::format('1234567.891', max(0, min(4, $decimals)))),
        ]);
    }
}
