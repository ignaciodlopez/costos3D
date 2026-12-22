<?php

namespace App\Services;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

final readonly class CostBreakdown
{
    /** Decimales con los que se guardan los importes en la base. */
    public const STORAGE_SCALE = 4;

    public function __construct(
        public BigDecimal $energyCost,
        public BigDecimal $materialCost,
        public BigDecimal $baseCost,
        public BigDecimal $withAmortization,
        public BigDecimal $withOther,
        public BigDecimal $finalPrice,
    ) {}

    /** Lo que se gana: precio final menos el costo total. */
    public function profit(): BigDecimal
    {
        return $this->finalPrice->minus($this->withOther);
    }

    /**
     * Ganancia como porcentaje del precio de venta (margen).
     * No es lo mismo que la "utilidad" configurada, que es un recargo sobre el costo:
     * 100 % de recargo equivale a 50 % de margen.
     */
    public function margin(): ?BigDecimal
    {
        if ($this->finalPrice->isZero()) {
            return null;
        }

        return $this->profit()->multipliedBy(100)->dividedBy($this->finalPrice, 2, RoundingMode::HalfUp);
    }

    /** @return array<string, string> Importes listos para guardar (4 decimales). */
    public function toArray(): array
    {
        return array_map(
            fn (BigDecimal $value) => (string) $value->toScale(self::STORAGE_SCALE, RoundingMode::HalfUp),
            [
                'energy_cost' => $this->energyCost,
                'material_cost' => $this->materialCost,
                'base_cost' => $this->baseCost,
                'with_amortization' => $this->withAmortization,
                'with_other' => $this->withOther,
                'final_price' => $this->finalPrice,
            ],
        );
    }
}
