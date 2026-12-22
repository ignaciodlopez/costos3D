<?php

namespace App\Services;

use App\Support\Decimal;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use InvalidArgumentException;

/**
 * Datos de entrada para calcular el costo de una impresión.
 * Los porcentajes se expresan en "puntos" (40 = 40 %), no como fracción.
 */
final readonly class CostInput
{
    public BigDecimal $weightGrams;

    public BigDecimal $minutes;

    public BigDecimal $powerKw;

    public BigDecimal $filamentPricePerKg;

    public BigDecimal $kwhPrice;

    public BigDecimal $amortizationPct;

    public BigDecimal $otherPct;

    public BigDecimal $profitPct;

    /**
     * Acepta BigDecimal, enteros, floats o strings numéricos (con punto o coma).
     *
     * @throws InvalidArgumentException si algún valor no es un número o es negativo.
     */
    public function __construct(
        mixed $weightGrams,
        mixed $minutes,
        mixed $powerKw,
        mixed $filamentPricePerKg,
        mixed $kwhPrice,
        mixed $amortizationPct,
        mixed $otherPct,
        mixed $profitPct,
    ) {
        $this->weightGrams = self::nonNegative($weightGrams, 'weightGrams');
        $this->minutes = self::nonNegative($minutes, 'minutes');
        $this->powerKw = self::nonNegative($powerKw, 'powerKw');
        $this->filamentPricePerKg = self::nonNegative($filamentPricePerKg, 'filamentPricePerKg');
        $this->kwhPrice = self::nonNegative($kwhPrice, 'kwhPrice');
        $this->amortizationPct = self::nonNegative($amortizationPct, 'amortizationPct');
        $this->otherPct = self::nonNegative($otherPct, 'otherPct');
        $this->profitPct = self::nonNegative($profitPct, 'profitPct');
    }

    private static function nonNegative(mixed $value, string $name): BigDecimal
    {
        $number = Decimal::parse($value)
            ?? throw new InvalidArgumentException("El valor de {$name} no es un número.");

        if ($number->isNegative()) {
            throw new InvalidArgumentException("El valor de {$name} no puede ser negativo.");
        }

        return $number;
    }

    public function hours(): BigDecimal
    {
        return $this->minutes->dividedBy(60, 4, RoundingMode::HalfUp);
    }

    /** Energía consumida: horas × kW. */
    public function energyKwh(): BigDecimal
    {
        return $this->minutes->multipliedBy($this->powerKw)->dividedBy(60, 4, RoundingMode::HalfUp);
    }
}
