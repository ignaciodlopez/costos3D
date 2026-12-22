<?php

namespace Tests\Unit;

use App\Services\CostBreakdown;
use App\Services\CostCalculator;
use App\Services\CostInput;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class CostCalculatorTest extends TestCase
{
    /** @param array<string, mixed> $overrides */
    private function calculate(array $overrides = []): CostBreakdown
    {
        // Valores de ejemplo de ARTILLERY.xlsx
        $input = new CostInput(...array_merge([
            'weightGrams' => 400,
            'minutes' => 960,
            'powerKw' => '0.35',
            'filamentPricePerKg' => 23000,
            'kwhPrice' => 277,
            'amortizationPct' => 40,
            'otherPct' => 40,
            'profitPct' => 100,
        ], $overrides));

        return (new CostCalculator)->calculate($input);
    }

    private function assertDecimal(string $expected, mixed $actual): void
    {
        $this->assertTrue($actual->isEqualTo($expected), "Se esperaba {$expected} y se obtuvo {$actual}");
    }

    #[Test]
    public function it_matches_the_excel_spreadsheet_exactly(): void
    {
        $r = $this->calculate();

        $this->assertDecimal('1551.2', $r->energyCost);
        $this->assertDecimal('9200', $r->materialCost);
        $this->assertDecimal('10751.2', $r->baseCost);          // D20
        $this->assertDecimal('15051.68', $r->withAmortization); // D21
        $this->assertDecimal('21072.352', $r->withOther);       // D22
        $this->assertDecimal('42144.704', $r->finalPrice);      // D23
        $this->assertDecimal('21072.352', $r->profit());
    }

    #[Test]
    public function it_has_no_floating_point_drift(): void
    {
        // Con float, 0.1 + 0.2 da 0.30000000000000004.
        $r = $this->calculate(['weightGrams' => '0.1', 'filamentPricePerKg' => 1000, 'minutes' => 0,
            'amortizationPct' => 0, 'otherPct' => 0, 'profitPct' => 0]);
        $plus = $this->calculate(['weightGrams' => '0.2', 'filamentPricePerKg' => 1000, 'minutes' => 0,
            'amortizationPct' => 0, 'otherPct' => 0, 'profitPct' => 0]);

        $this->assertDecimal('0.3', $r->finalPrice->plus($plus->finalPrice));
    }

    #[Test]
    public function it_accepts_comma_decimals(): void
    {
        $this->assertDecimal('42144.704', $this->calculate(['powerKw' => '0,35'])->finalPrice);
    }

    #[Test]
    public function zero_percentages_leave_the_base_cost_untouched(): void
    {
        $r = $this->calculate(['amortizationPct' => 0, 'otherPct' => 0, 'profitPct' => 0]);

        $this->assertDecimal('10751.2', $r->finalPrice);
    }

    #[Test]
    public function zero_weight_and_time_cost_nothing(): void
    {
        $r = $this->calculate(['weightGrams' => 0, 'minutes' => 0]);

        $this->assertTrue($r->baseCost->isZero());
        $this->assertTrue($r->finalPrice->isZero());
    }

    #[Test]
    public function it_stores_amounts_with_four_decimals(): void
    {
        $this->assertSame([
            'energy_cost' => '1551.2000',
            'material_cost' => '9200.0000',
            'base_cost' => '10751.2000',
            'with_amortization' => '15051.6800',
            'with_other' => '21072.3520',
            'final_price' => '42144.7040',
        ], $this->calculate()->toArray());
    }

    #[Test]
    public function margin_on_sale_is_not_the_markup_on_cost(): void
    {
        $result = $this->calculate();   // recargo de 100 % sobre el costo

        $this->assertSame('50.00', (string) $result->margin());
        // Con un recargo de 25 % la ganancia es el 20 % del precio de venta.
        $this->assertSame('20.00', (string) $this->calculate(['profitPct' => 25])->margin());
        // Sin recargo no hay ganancia.
        $this->assertSame('0.00', (string) $this->calculate(['profitPct' => 0])->margin());
    }

    #[Test]
    public function margin_is_undefined_when_the_price_is_zero(): void
    {
        $result = $this->calculate(['weightGrams' => 0, 'minutes' => 0]);

        $this->assertNull($result->margin());
    }

    #[Test]
    public function negative_values_are_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->calculate(['weightGrams' => -1]);
    }

    #[Test]
    public function non_numeric_values_are_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->calculate(['kwhPrice' => 'abc']);
    }
}
