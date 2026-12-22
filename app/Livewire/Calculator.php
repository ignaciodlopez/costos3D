<?php

namespace App\Livewire;

use App\Actions\CreateQuote;
use App\Enums\SettingKey;
use App\Models\Filament;
use App\Models\Printer;
use App\Models\Quote;
use App\Models\Setting;
use App\Rules\DecimalNumber;
use App\Services\CostCalculator;
use App\Services\CostInput;
use App\Support\Decimal;
use App\Support\QuoteDraft;
use Brick\Math\BigDecimal;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;

#[Title('Cotización · Costos3D')]
class Calculator extends Component
{
    /** Datos de la pieza: siempre forman parte del borrador. */
    private const JOB_FIELDS = ['partName', 'client', 'notes', 'weightGrams', 'hours', 'mins'];

    /**
     * Valores que arrancan desde un perfil (impresora, filamento) o desde Configuración.
     * Pasan al borrador solo si se modificaron, para que un cambio posterior de precios
     * en los perfiles no quede congelado en un borrador viejo.
     */
    private const REFERENCE_FIELDS = ['powerKw', 'pricePerKg', 'kwhPrice', 'amortizationPct', 'otherPct', 'profitPct'];

    // Selección
    public ?int $printerId = null;

    public ?int $filamentId = null;

    // Máquina y material: se completan desde la selección, pero se pueden editar.
    public string $powerKw = '';

    public string $pricePerKg = '';

    // Modelo a imprimir
    public string $weightGrams = '';

    public string $hours = '';

    public string $mins = '';

    // Parámetros: vienen de Configuración y se pueden ajustar para esta pieza.
    public string $kwhPrice = '';

    public string $amortizationPct = '';

    public string $otherPct = '';

    public string $profitPct = '';

    // Datos de la cotización
    public string $partName = '';

    public string $client = '';

    public string $notes = '';

    /** Cotización de la que se partió al recotizar (solo para avisarlo en pantalla). */
    public ?int $fromQuoteId = null;

    /** Cotización recién guardada: si el envío se repite, no se crea otra. */
    public ?int $savedQuoteId = null;

    /** Falso cuando el borrador ya no corresponde (se guardó o se empezó de nuevo). */
    protected bool $keepDraft = true;

    protected ?Printer $printerModel = null;

    protected ?Filament $filamentModel = null;

    public function mount(): void
    {
        $this->loadDefaults();

        if ($draft = QuoteDraft::get()) {
            $this->restoreDraft($draft);
        }
    }

    /** Impresora y filamento usados la última vez (o los primeros activos) y los parámetros de Configuración. */
    private function loadDefaults(): void
    {
        $this->resetParameters();
        $this->selectPrinter($this->rememberedPrinter());
        $this->selectFilament($this->rememberedFilament());
    }

    private function rememberedPrinter(): ?Printer
    {
        $id = (int) Setting::get(SettingKey::LastPrinterId);

        return ($id ? Printer::query()->active()->find($id) : null)
            ?? Printer::query()->active()->orderBy('name')->first();
    }

    private function rememberedFilament(): ?Filament
    {
        $id = (int) Setting::get(SettingKey::LastFilamentId);

        return ($id ? Filament::query()->active()->find($id) : null)
            ?? Filament::query()->active()->orderBy('name')->first();
    }

    /** @param array<string, mixed> $draft */
    private function restoreDraft(array $draft): void
    {
        // null = se trabajaba sin perfil (manual). Si el perfil ya no existe, queda el elegido por defecto.
        if (array_key_exists('printerId', $draft)) {
            if ($draft['printerId'] === null) {
                $this->selectPrinter(null);
            } elseif ($printer = Printer::query()->find((int) $draft['printerId'])) {
                $this->selectPrinter($printer);
            }
        }
        if (array_key_exists('filamentId', $draft)) {
            if ($draft['filamentId'] === null) {
                $this->selectFilament(null);
            } elseif ($filament = Filament::query()->find((int) $draft['filamentId'])) {
                $this->selectFilament($filament);
            }
        }

        foreach ([...self::JOB_FIELDS, ...self::REFERENCE_FIELDS] as $field) {
            if (isset($draft[$field]) && is_string($draft[$field])) {
                $this->{$field} = $draft[$field];
            }
        }

        $this->fromQuoteId = isset($draft['fromQuoteId']) ? (int) $draft['fromQuoteId'] : null;
    }

    /** Se ejecuta al final de cada interacción: deja el borrador al día sin que la persona tenga que guardarlo. */
    public function dehydrate(): void
    {
        if (! $this->keepDraft || ! $this->hasDraft()) {
            QuoteDraft::forget();

            return;
        }

        $draft = ['printerId' => $this->printerId, 'filamentId' => $this->filamentId, 'fromQuoteId' => $this->fromQuoteId];
        foreach (self::JOB_FIELDS as $field) {
            $draft[$field] = $this->{$field};
        }
        foreach (self::REFERENCE_FIELDS as $field) {
            if ($this->reference($field) === null || $this->isModified($field)) {
                $draft[$field] = $this->{$field};
            }
        }

        QuoteDraft::put($draft);
    }

    /** Hay trabajo para no perder: algún dato de la pieza o algún valor ajustado. */
    public function hasDraft(): bool
    {
        foreach (self::JOB_FIELDS as $field) {
            if (trim($this->{$field}) !== '') {
                return true;
            }
        }

        foreach (self::REFERENCE_FIELDS as $field) {
            if ($this->isModified($field)) {
                return true;
            }
        }

        return false;
    }

    // Selección de perfiles ------------------------------------------------------

    private function selectPrinter(?Printer $printer): void
    {
        $this->printerId = $printer?->id;
        $this->printerModel = $printer;

        if ($printer) {
            $this->powerKw = Decimal::forInput($printer->power_kw, 4);
            $this->resetValidation('powerKw');
        }
    }

    private function selectFilament(?Filament $filament): void
    {
        $this->filamentId = $filament?->id;
        $this->filamentModel = $filament;

        if ($filament) {
            $this->pricePerKg = Decimal::forInput($filament->price_per_kg, 4);
            $this->resetValidation('pricePerKg');
        }
    }

    private function selectedPrinter(): ?Printer
    {
        if ($this->printerId !== null && $this->printerModel?->id !== $this->printerId) {
            $this->printerModel = Printer::query()->find($this->printerId);
        }

        return $this->printerId === null ? null : $this->printerModel;
    }

    private function selectedFilament(): ?Filament
    {
        if ($this->filamentId !== null && $this->filamentModel?->id !== $this->filamentId) {
            $this->filamentModel = Filament::query()->find($this->filamentId);
        }

        return $this->filamentId === null ? null : $this->filamentModel;
    }

    public function updatedPrinterId(mixed $id): void
    {
        $this->selectPrinter($id ? Printer::query()->find((int) $id) : null);
        Setting::set(SettingKey::LastPrinterId, (string) ($this->printerId ?? ''));
    }

    public function updatedFilamentId(mixed $id): void
    {
        $this->selectFilament($id ? Filament::query()->find((int) $id) : null);
        Setting::set(SettingKey::LastFilamentId, (string) ($this->filamentId ?? ''));
    }

    // Valores del perfil frente a valores modificados ----------------------------------

    /** Valor que corresponde según el perfil o Configuración, o null si el dato es manual (sin perfil). */
    private function reference(string $field): ?string
    {
        return match ($field) {
            'powerKw' => $this->selectedPrinter()?->power_kw,
            'pricePerKg' => $this->selectedFilament()?->price_per_kg,
            'kwhPrice' => Setting::get(SettingKey::KwhPrice),
            'amortizationPct' => Setting::get(SettingKey::AmortizationPct),
            'otherPct' => Setting::get(SettingKey::OtherPct),
            'profitPct' => Setting::get(SettingKey::ProfitPct),
            default => null,
        };
    }

    /** El valor se cambió a mano para esta cotización. Un dato manual sin perfil no cuenta como modificación. */
    public function isModified(string $field): bool
    {
        $reference = Decimal::parse($this->reference($field));
        if ($reference === null) {
            return false;
        }

        $current = Decimal::parse($this->{$field});

        return $current === null || ! $current->isEqualTo($reference);
    }

    /** El valor original, listo para mostrar ("0,35 kW"), si lo hay. */
    public function referenceLabel(string $field): ?string
    {
        $reference = $this->reference($field);
        if ($reference === null) {
            return null;
        }

        return match ($field) {
            'powerKw' => num($reference, 4).' kW',
            'pricePerKg' => money($reference).' por kg',
            'kwhPrice' => money($reference, 2).' por kWh',
            default => num($reference).' %',
        };
    }

    public function restoreField(string $field): void
    {
        if (! in_array($field, self::REFERENCE_FIELDS, true)) {
            return;
        }

        if ($reference = $this->reference($field)) {
            $this->{$field} = Decimal::forInput($reference, 4);
            $this->resetValidation($field);
        }
    }

    /** Vuelve las tarifas y los porcentajes a los valores de Configuración. */
    public function resetParameters(): void
    {
        $this->kwhPrice = Decimal::forInput(Setting::get(SettingKey::KwhPrice), 4);
        $this->amortizationPct = Decimal::forInput(Setting::get(SettingKey::AmortizationPct));
        $this->otherPct = Decimal::forInput(Setting::get(SettingKey::OtherPct));
        $this->profitPct = Decimal::forInput(Setting::get(SettingKey::ProfitPct));
    }

    public function newQuote(): void
    {
        $this->reset();
        $this->resetValidation();
        $this->loadDefaults();
        QuoteDraft::forget();
    }

    // Cálculo --------------------------------------------------------------------

    /** Tiempo total en minutos, o null si falta o no son horas y minutos enteros. */
    public function totalMinutes(): ?BigDecimal
    {
        if (trim($this->hours) === '' && trim($this->mins) === '') {
            return null;
        }

        $hours = trim($this->hours) === '' ? BigDecimal::zero() : Decimal::parse($this->hours);
        $mins = trim($this->mins) === '' ? BigDecimal::zero() : Decimal::parse($this->mins);

        if ($hours === null || $mins === null || $hours->hasNonZeroFractionalPart() || $mins->hasNonZeroFractionalPart()) {
            return null;
        }

        return $hours->multipliedBy(60)->plus($mins);
    }

    /** Arma la entrada del cálculo, o null si falta algún dato o es inválido. */
    public function buildInput(): ?CostInput
    {
        $minutes = $this->totalMinutes();
        if ($minutes === null || ! $minutes->isPositive()) {
            return null;
        }

        $values = [
            Decimal::parse($this->weightGrams),
            $minutes,
            Decimal::parse($this->powerKw),
            Decimal::parse($this->pricePerKg),
            Decimal::parse($this->kwhPrice),
            Decimal::parse($this->amortizationPct),
            Decimal::parse($this->otherPct),
            Decimal::parse($this->profitPct),
        ];

        foreach ($values as $value) {
            if ($value === null || $value->isNegative()) {
                return null;
            }
        }

        return new CostInput(...$values);
    }

    /**
     * Datos que faltan (o no se entienden) para poder calcular.
     *
     * @return list<string>
     */
    public function missingForResult(): array
    {
        $missing = [];
        $isMissing = static fn (?BigDecimal $value) => $value === null || $value->isNegative();

        if ($isMissing(Decimal::parse($this->weightGrams))) {
            $missing[] = 'peso';
        }

        $minutes = $this->totalMinutes();
        if ($minutes === null || ! $minutes->isPositive()) {
            $missing[] = 'tiempo de impresión';
        }

        $labels = [
            'powerKw' => 'potencia de la impresora',
            'pricePerKg' => 'precio del filamento',
            'kwhPrice' => 'tarifa eléctrica',
            'amortizationPct' => '% de amortización',
            'otherPct' => '% de otras variables',
            'profitPct' => '% de utilidad',
        ];
        foreach ($labels as $field => $label) {
            if ($isMissing(Decimal::parse($this->{$field}))) {
                $missing[] = $label;
            }
        }

        return $missing;
    }

    // Guardado -------------------------------------------------------------------

    /** @return array<string, array<int, mixed>> */
    protected function rules(): array
    {
        return [
            'partName' => ['required', 'string', 'max:150'],
            'client' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'weightGrams' => ['required', DecimalNumber::nonNegative()],
            'hours' => ['nullable', 'integer', 'min:0'],
            'mins' => ['nullable', 'integer', 'min:0'],
            'powerKw' => ['required', DecimalNumber::nonNegative()],
            'pricePerKg' => ['required', DecimalNumber::nonNegative()],
            'kwhPrice' => ['required', DecimalNumber::nonNegative()],
            'amortizationPct' => ['required', DecimalNumber::nonNegative()],
            'otherPct' => ['required', DecimalNumber::nonNegative()],
            'profitPct' => ['required', DecimalNumber::nonNegative()],
        ];
    }

    /** Valida cada campo al editarlo; la pantalla muestra el error recién cuando se sale del campo. */
    public function updated(string $property): void
    {
        if (array_key_exists($property, $this->rules())) {
            $this->validateOnly($property);
        }
    }

    public function save(CreateQuote $createQuote): void
    {
        // Doble clic o Ctrl+S repetido: la cotización ya se guardó.
        if ($this->savedQuoteId !== null) {
            $this->redirectRoute('quotes.show', ['quote' => $this->savedQuoteId], navigate: true);

            return;
        }

        $this->validate();

        $input = $this->buildInput();
        if ($input === null) {
            $this->addError('hours', 'Indicá el tiempo de impresión en horas y minutos enteros.');

            return;
        }

        try {
            $quote = $createQuote->handle(
                input: $input,
                partName: $this->partName,
                client: $this->client,
                notes: $this->notes,
                printer: $this->selectedPrinter(),
                filament: $this->selectedFilament(),
            );
        } catch (Throwable $e) {
            // Solo la clase del error: el mensaje puede traer los datos de la cotización.
            Log::error('No se pudo guardar una cotización.', ['exception' => $e::class]);
            $this->dispatch('notify', message: 'No se pudo guardar la cotización. Tus datos siguen cargados: probá de nuevo.', type: 'error');

            return;
        }

        $this->savedQuoteId = $quote->id;
        $this->keepDraft = false;
        QuoteDraft::forget();

        session()->flash('status', "Cotización N° {$quote->number()} guardada.");
        $this->redirectRoute('quotes.show', ['quote' => $quote], navigate: true);
    }

    public function render(): View
    {
        $input = $this->buildInput();

        $modified = [];
        foreach (self::REFERENCE_FIELDS as $field) {
            $modified[$field] = $this->isModified($field);
        }

        $missingForResult = $this->missingForResult();

        return view('livewire.calculator', [
            'printers' => Printer::query()->activeOr($this->printerId)->orderBy('name')->get(),
            'filaments' => Filament::query()->activeOr($this->filamentId)->orderBy('name')->get(),
            'input' => $input,
            'result' => $input ? app(CostCalculator::class)->calculate($input) : null,
            'modified' => $modified,
            'missingForResult' => $missingForResult,
            'missingForSave' => trim($this->partName) === '' ? [...$missingForResult, 'nombre de la pieza'] : $missingForResult,
            'hasDraft' => $this->hasDraft(),
            'fromQuote' => $this->fromQuoteId ? Quote::formatNumber($this->fromQuoteId) : null,
        ]);
    }
}
