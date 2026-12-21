<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Datos de entrada para calcular el costo de una impresión.
 * Los porcentajes se expresan en "puntos" (40 = 40 %), no como fracción.
 */
final readonly class CostInput
{
    public function __construct(
        public float $weightGrams,
        public float $minutes,
        public float $powerKw,
        public float $filamentPricePerKg,
        public float $kwhPrice,
        public float $amortizationPct,
        public float $otherPct,
        public float $profitPct,
    ) {
        foreach (get_object_vars($this) as $name => $value) {
            if ($value < 0) {
                throw new InvalidArgumentException("El valor de {$name} no puede ser negativo.");
            }
        }
    }
}
