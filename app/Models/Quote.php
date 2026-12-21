<?php

namespace App\Models;

use App\Services\CostBreakdown;
use App\Services\CostInput;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Quote extends Model
{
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
            'weight_grams' => 'float',
            'minutes' => 'integer',
            'power_kw' => 'float',
            'price_per_kg' => 'float',
            'kwh_price' => 'float',
            'amortization_pct' => 'float',
            'other_pct' => 'float',
            'profit_pct' => 'float',
            'energy_cost' => 'float',
            'material_cost' => 'float',
            'base_cost' => 'float',
            'with_amortization' => 'float',
            'with_other' => 'float',
            'final_price' => 'float',
        ];
    }

    public function printer(): BelongsTo
    {
        return $this->belongsTo(Printer::class);
    }

    public function filament(): BelongsTo
    {
        return $this->belongsTo(Filament::class);
    }

    /** Atributos que guardan una copia de los parámetros y del resultado. */
    public static function snapshot(CostInput $in, CostBreakdown $out): array
    {
        return [
            'weight_grams' => $in->weightGrams,
            'minutes' => (int) round($in->minutes),
            'power_kw' => $in->powerKw,
            'price_per_kg' => $in->filamentPricePerKg,
            'kwh_price' => $in->kwhPrice,
            'amortization_pct' => $in->amortizationPct,
            'other_pct' => $in->otherPct,
            'profit_pct' => $in->profitPct,
            ...$out->toArray(),
        ];
    }

    public function durationLabel(): string
    {
        return sprintf('%d h %02d min', intdiv($this->minutes, 60), $this->minutes % 60);
    }
}
