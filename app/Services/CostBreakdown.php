<?php

namespace App\Services;

final readonly class CostBreakdown
{
    public function __construct(
        public float $energyCost,
        public float $materialCost,
        public float $baseCost,
        public float $withAmortization,
        public float $withOther,
        public float $finalPrice,
    ) {}

    /** @return array<string, float> */
    public function toArray(): array
    {
        return [
            'energy_cost' => $this->energyCost,
            'material_cost' => $this->materialCost,
            'base_cost' => $this->baseCost,
            'with_amortization' => $this->withAmortization,
            'with_other' => $this->withOther,
            'final_price' => $this->finalPrice,
        ];
    }
}
