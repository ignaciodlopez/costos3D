<?php

namespace App\Services;

/**
 * Replica las fórmulas de ARTILLERY.xlsx (Costo de Impresión 3D FDM).
 *
 *   D20 costo base       = (minutos/60 × kW × $kWh) + (gramos/1000 × $kg)
 *   D21 con amortización = D20 × (1 + amortización)
 *   D22 con otros        = D21 × (1 + otros)
 *   D23 precio final     = D22 × (1 + utilidad)
 *
 * Los porcentajes son acumulativos: cada uno se aplica sobre el paso anterior.
 */
final class CostCalculator
{
    public function calculate(CostInput $in): CostBreakdown
    {
        $energy = ($in->minutes / 60) * $in->powerKw * $in->kwhPrice;
        $material = ($in->weightGrams / 1000) * $in->filamentPricePerKg;
        $base = $energy + $material;

        $withAmortization = $base * (1 + $in->amortizationPct / 100);
        $withOther = $withAmortization * (1 + $in->otherPct / 100);
        $final = $withOther * (1 + $in->profitPct / 100);

        return new CostBreakdown(
            energyCost: $energy,
            materialCost: $material,
            baseCost: $base,
            withAmortization: $withAmortization,
            withOther: $withOther,
            finalPrice: $final,
        );
    }
}
