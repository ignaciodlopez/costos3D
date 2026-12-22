<?php

namespace App\Services;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

/**
 * Replica las fórmulas de ARTILLERY.xlsx (Costo de Impresión 3D FDM).
 *
 *   D20 costo base       = (minutos/60 × kW × $kWh) + (gramos/1000 × $kg)
 *   D21 con amortización = D20 × (1 + amortización)
 *   D22 con otros        = D21 × (1 + otros)
 *   D23 precio final     = D22 × (1 + utilidad)
 *
 * Los porcentajes son acumulativos: cada uno se aplica sobre el paso anterior.
 * Todo se calcula con decimales exactos; solo se redondea al dividir, a 10 decimales.
 */
final class CostCalculator
{
    private const SCALE = 10;

    public function calculate(CostInput $in): CostBreakdown
    {
        $energy = $in->minutes
            ->multipliedBy($in->powerKw)
            ->multipliedBy($in->kwhPrice)
            ->dividedBy(60, self::SCALE, RoundingMode::HalfUp);

        $material = $in->weightGrams
            ->multipliedBy($in->filamentPricePerKg)
            ->dividedBy(1000, self::SCALE, RoundingMode::HalfUp);

        $base = $energy->plus($material);
        $withAmortization = $this->addPercentage($base, $in->amortizationPct);
        $withOther = $this->addPercentage($withAmortization, $in->otherPct);
        $final = $this->addPercentage($withOther, $in->profitPct);

        return new CostBreakdown(
            energyCost: $energy,
            materialCost: $material,
            baseCost: $base,
            withAmortization: $withAmortization,
            withOther: $withOther,
            finalPrice: $final,
        );
    }

    /** valor × (1 + pct/100) */
    private function addPercentage(BigDecimal $value, BigDecimal $pct): BigDecimal
    {
        return $value->multipliedBy($pct->plus(100))->dividedBy(100, self::SCALE, RoundingMode::HalfUp);
    }
}
