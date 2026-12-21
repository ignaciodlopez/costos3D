<?php

namespace Tests\Unit;

use App\Services\CostCalculator;
use App\Services\CostInput;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class CostCalculatorTest extends TestCase
{
    private function input(array $overrides = []): CostInput
    {
        // Valores de ejemplo de ARTILLERY.xlsx
        return new CostInput(...array_merge([
            'weightGrams' => 400,
            'minutes' => 960,
            'powerKw' => 0.35,
            'filamentPricePerKg' => 23000,
            'kwhPrice' => 277,
            'amortizationPct' => 40,
            'otherPct' => 40,
            'profitPct' => 100,
        ], $overrides));
    }

    #[Test]
    public function it_matches_the_excel_spreadsheet(): void
    {
        $r = (new CostCalculator)->calculate($this->input());

        $this->assertEqualsWithDelta(1551.2, $r->energyCost, 1e-9);
        $this->assertEqualsWithDelta(9200, $r->materialCost, 1e-9);
        $this->assertEqualsWithDelta(10751.2, $r->baseCost, 1e-9);      // D20
        $this->assertEqualsWithDelta(15051.68, $r->withAmortization, 1e-9); // D21
        $this->assertEqualsWithDelta(21072.352, $r->withOther, 1e-9);   // D22
        $this->assertEqualsWithDelta(42144.704, $r->finalPrice, 1e-9);  // D23
    }

    #[Test]
    public function zero_percentages_leave_the_base_cost_untouched(): void
    {
        $r = (new CostCalculator)->calculate($this->input([
            'amortizationPct' => 0, 'otherPct' => 0, 'profitPct' => 0,
        ]));

        $this->assertEqualsWithDelta(10751.2, $r->finalPrice, 1e-9);
    }

    #[Test]
    public function zero_weight_and_time_cost_nothing(): void
    {
        $r = (new CostCalculator)->calculate($this->input(['weightGrams' => 0, 'minutes' => 0]));

        $this->assertSame(0.0, $r->baseCost);
        $this->assertSame(0.0, $r->finalPrice);
    }

    #[Test]
    public function only_energy_when_weight_is_zero(): void
    {
        $r = (new CostCalculator)->calculate($this->input(['weightGrams' => 0]));

        $this->assertEqualsWithDelta(1551.2, $r->baseCost, 1e-9);
        $this->assertSame(0.0, $r->materialCost);
    }

    #[Test]
    public function negative_values_are_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->input(['weightGrams' => -1]);
    }
}
