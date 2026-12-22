<?php

namespace App\Models;

use App\Services\CostBreakdown;
use App\Services\CostInput;
use App\Support\Decimal;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Database\Factories\QuoteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Cotización guardada. Los importes y parámetros son una copia del momento en
 * que se cotizó: no cambian si después se editan precios, impresoras o filamentos.
 * Los decimales se leen como string ("10751.2000") para no perder precisión.
 *
 * @property int $id
 * @property string $part_name
 * @property string|null $client
 * @property string|null $notes
 * @property int|null $printer_id
 * @property int|null $filament_id
 * @property string|null $printer_name
 * @property string|null $filament_name
 * @property string $weight_grams
 * @property int $minutes
 * @property string $power_kw
 * @property string $price_per_kg
 * @property string $kwh_price
 * @property string $amortization_pct
 * @property string $other_pct
 * @property string $profit_pct
 * @property string $energy_cost
 * @property string $material_cost
 * @property string $base_cost
 * @property string $with_amortization
 * @property string $with_other
 * @property string $final_price
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Printer|null $printer
 * @property-read Filament|null $filament
 */
class Quote extends Model
{
    /** @use HasFactory<QuoteFactory> */
    use HasFactory;

    protected $fillable = [
        'part_name', 'client', 'notes',
        'printer_id', 'filament_id', 'printer_name', 'filament_name',
        'weight_grams', 'minutes',
        'power_kw', 'price_per_kg', 'kwh_price', 'amortization_pct', 'other_pct', 'profit_pct',
        'energy_cost', 'material_cost', 'base_cost', 'with_amortization', 'with_other', 'final_price',
    ];

    protected function casts(): array
    {
        return [
            'weight_grams' => 'decimal:2',
            'minutes' => 'integer',
            'power_kw' => 'decimal:4',
            'price_per_kg' => 'decimal:2',
            'kwh_price' => 'decimal:4',
            'amortization_pct' => 'decimal:2',
            'other_pct' => 'decimal:2',
            'profit_pct' => 'decimal:2',
            'energy_cost' => 'decimal:4',
            'material_cost' => 'decimal:4',
            'base_cost' => 'decimal:4',
            'with_amortization' => 'decimal:4',
            'with_other' => 'decimal:4',
            'final_price' => 'decimal:4',
        ];
    }

    /** @return BelongsTo<Printer, $this> */
    public function printer(): BelongsTo
    {
        return $this->belongsTo(Printer::class);
    }

    /** @return BelongsTo<Filament, $this> */
    public function filament(): BelongsTo
    {
        return $this->belongsTo(Filament::class);
    }

    /**
     * Atributos que guardan una copia de los parámetros y del resultado.
     *
     * @return array<string, string|int>
     */
    public static function snapshot(CostInput $in, CostBreakdown $out): array
    {
        $scale = fn (BigDecimal $value, int $decimals) => (string) $value->toScale($decimals, RoundingMode::HalfUp);

        return [
            'weight_grams' => $scale($in->weightGrams, 2),
            'minutes' => $in->minutes->toScale(0, RoundingMode::HalfUp)->toInt(),
            'power_kw' => $scale($in->powerKw, 4),
            'price_per_kg' => $scale($in->filamentPricePerKg, 2),
            'kwh_price' => $scale($in->kwhPrice, 4),
            'amortization_pct' => $scale($in->amortizationPct, 2),
            'other_pct' => $scale($in->otherPct, 2),
            'profit_pct' => $scale($in->profitPct, 2),
            ...$out->toArray(),
        ];
    }

    public function durationLabel(): string
    {
        return self::formatDuration($this->minutes);
    }

    /** "16 h 00 min". */
    public static function formatDuration(int $minutes): string
    {
        return sprintf('%d h %02d min', intdiv($minutes, 60), $minutes % 60);
    }

    public function energyKwh(): BigDecimal
    {
        return Decimal::of($this->power_kw)->multipliedBy($this->minutes)->dividedBy(60, 4, RoundingMode::HalfUp);
    }

    public function profit(): BigDecimal
    {
        return $this->breakdown()->profit();
    }

    /** Los datos con los que se calculó, tal como quedaron guardados (no se recalculan). */
    public function input(): CostInput
    {
        return new CostInput(
            $this->weight_grams, $this->minutes, $this->power_kw, $this->price_per_kg,
            $this->kwh_price, $this->amortization_pct, $this->other_pct, $this->profit_pct,
        );
    }

    /** El resultado guardado. Cambiar tarifas o perfiles después no lo modifica. */
    public function breakdown(): CostBreakdown
    {
        return new CostBreakdown(
            Decimal::of($this->energy_cost), Decimal::of($this->material_cost), Decimal::of($this->base_cost),
            Decimal::of($this->with_amortization), Decimal::of($this->with_other), Decimal::of($this->final_price),
        );
    }

    /** Ganancia como % del precio de venta, con los importes guardados en la cotización. */
    public function margin(): ?BigDecimal
    {
        return $this->breakdown()->margin();
    }

    public function number(): string
    {
        return self::formatNumber($this->id);
    }

    /** Número de cotización con ceros a la izquierda: 0007. */
    public static function formatNumber(int $id): string
    {
        return str_pad((string) $id, 4, '0', STR_PAD_LEFT);
    }
}
