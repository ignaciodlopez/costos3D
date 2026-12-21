<?php

namespace App\Livewire;

use App\Models\Filament;
use App\Models\Printer;
use App\Models\Quote;
use App\Models\Setting;
use App\Services\CostCalculator;
use App\Services\CostInput;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Calculadora · Costos3D')]
class Calculator extends Component
{
    // Selección
    public ?int $printerId = null;

    public ?int $filamentId = null;

    // Valores de máquina y material (se completan desde la selección, pero se pueden editar)
    public $powerKw = '';

    public $pricePerKg = '';

    // Modelo a imprimir
    public $weightGrams = '';

    public $hours = '';

    public $mins = '';

    // Parámetros (vienen de Configuración, se pueden ajustar para esta pieza)
    public $kwhPrice = '';

    public $amortizationPct = '';

    public $otherPct = '';

    public $profitPct = '';

    // Datos de la cotización
    public string $partName = '';

    public string $client = '';

    public string $notes = '';

    public function mount(): void
    {
        $this->loadDefaults();

        $from = request()->integer('desde');
        if ($from && ($quote = Quote::query()->find($from))) {
            $this->loadFromQuote($quote);
        }
    }

    /** Carga impresora, filamento y parámetros actuales. */
    private function loadDefaults(): void
    {
        $settings = Setting::allValues();
        $this->kwhPrice = $settings['kwh_price'];
        $this->amortizationPct = $settings['amortization_pct'];
        $this->otherPct = $settings['other_pct'];
        $this->profitPct = $settings['profit_pct'];

        $printer = Printer::query()->active()->orderBy('name')->first();
        $this->printerId = $printer?->id;
        $this->powerKw = $printer ? (string) $printer->power_kw : '';

        $filament = Filament::query()->active()->orderBy('name')->first();
        $this->filamentId = $filament?->id;
        $this->pricePerKg = $filament ? (string) $filament->price_per_kg : '';
    }

    /**
     * "Recotizar": toma la pieza de una cotización anterior con los precios de hoy.
     * Si la impresora o el filamento ya no existen, usa los valores guardados.
     */
    private function loadFromQuote(Quote $quote): void
    {
        $this->partName = $quote->part_name;
        $this->client = (string) $quote->client;
        $this->notes = (string) $quote->notes;
        $this->weightGrams = (string) $quote->weight_grams;
        $this->hours = (string) intdiv($quote->minutes, 60);
        $this->mins = (string) ($quote->minutes % 60);

        $printer = $quote->printer;
        $this->printerId = $printer?->id;
        $this->powerKw = (string) ($printer?->power_kw ?? $quote->power_kw);

        $filament = $quote->filament;
        $this->filamentId = $filament?->id;
        $this->pricePerKg = (string) ($filament?->price_per_kg ?? $quote->price_per_kg);
    }

    public function updatedPrinterId($id): void
    {
        $this->printerId = $id ? (int) $id : null;
        if ($printer = Printer::query()->find($this->printerId)) {
            $this->powerKw = (string) $printer->power_kw;
        }
    }

    public function updatedFilamentId($id): void
    {
        $this->filamentId = $id ? (int) $id : null;
        if ($filament = Filament::query()->find($this->filamentId)) {
            $this->pricePerKg = (string) $filament->price_per_kg;
        }
    }

    public function resetParameters(): void
    {
        $settings = Setting::allValues();
        $this->kwhPrice = $settings['kwh_price'];
        $this->amortizationPct = $settings['amortization_pct'];
        $this->otherPct = $settings['other_pct'];
        $this->profitPct = $settings['profit_pct'];
    }

    public function newQuote(): void
    {
        $this->reset();
        $this->resetValidation();
        $this->loadDefaults();
    }

    public function totalMinutes(): ?float
    {
        $hours = parse_number($this->hours) ?? 0.0;
        $mins = parse_number($this->mins) ?? 0.0;

        if (trim((string) $this->hours) === '' && trim((string) $this->mins) === '') {
            return null;
        }

        return $hours * 60 + $mins;
    }

    /** Arma la entrada del cálculo, o null si falta algún dato o es inválido. */
    public function buildInput(): ?CostInput
    {
        $values = [
            'weightGrams' => parse_number($this->weightGrams),
            'minutes' => $this->totalMinutes(),
            'powerKw' => parse_number($this->powerKw),
            'filamentPricePerKg' => parse_number($this->pricePerKg),
            'kwhPrice' => parse_number($this->kwhPrice),
            'amortizationPct' => parse_number($this->amortizationPct),
            'otherPct' => parse_number($this->otherPct),
            'profitPct' => parse_number($this->profitPct),
        ];

        foreach ($values as $value) {
            if ($value === null || $value < 0) {
                return null;
            }
        }

        return new CostInput(...$values);
    }

    protected function rules(): array
    {
        return [
            'partName' => ['required', 'string', 'max:150'],
            'client' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'weightGrams' => ['required', 'numeric', 'min:0'],
            'hours' => ['nullable', 'integer', 'min:0'],
            'mins' => ['nullable', 'integer', 'min:0'],
            'powerKw' => ['required', 'numeric', 'min:0'],
            'pricePerKg' => ['required', 'numeric', 'min:0'],
            'kwhPrice' => ['required', 'numeric', 'min:0'],
            'amortizationPct' => ['required', 'numeric', 'min:0'],
            'otherPct' => ['required', 'numeric', 'min:0'],
            'profitPct' => ['required', 'numeric', 'min:0'],
        ];
    }

    public function save(): void
    {
        foreach (['weightGrams', 'powerKw', 'pricePerKg', 'kwhPrice', 'amortizationPct', 'otherPct', 'profitPct'] as $field) {
            $this->{$field} = str_replace(',', '.', trim((string) $this->{$field}));
        }

        $this->validate();

        if ($this->totalMinutes() === null) {
            $this->addError('hours', 'Indicá el tiempo de impresión.');

            return;
        }

        $input = $this->buildInput();
        $result = app(CostCalculator::class)->calculate($input);

        $printer = Printer::query()->find($this->printerId);
        $filament = Filament::query()->find($this->filamentId);

        $quote = Quote::query()->create([
            'part_name' => trim($this->partName),
            'client' => trim($this->client) ?: null,
            'notes' => trim($this->notes) ?: null,
            'printer_id' => $printer?->id,
            'filament_id' => $filament?->id,
            'printer_name' => $printer?->name,
            'filament_name' => $filament?->label(),
            ...Quote::snapshot($input, $result),
        ]);

        session()->flash('status', 'Cotización guardada.');
        $this->redirectRoute('quotes.show', ['quote' => $quote], navigate: true);
    }

    public function render()
    {
        $input = $this->buildInput();

        return view('livewire.calculator', [
            // Las activas, más la seleccionada aunque esté inactiva (al recotizar).
            'printers' => Printer::query()->where(fn ($q) => $q->where('active', true)->orWhere('id', $this->printerId))->orderBy('name')->get(),
            'filaments' => Filament::query()->where(fn ($q) => $q->where('active', true)->orWhere('id', $this->filamentId))->orderBy('name')->get(),
            'input' => $input,
            'result' => $input ? app(CostCalculator::class)->calculate($input) : null,
        ]);
    }
}
