<?php

namespace Tests\Unit;

use App\Support\Decimal;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class DecimalTest extends TestCase
{
    /** @return array<string, array{mixed, string|null}> */
    public static function inputs(): array
    {
        return [
            'coma decimal' => ['0,35', '0.35'],
            'punto decimal' => ['0.35', '0.35'],
            'tres decimales con cero' => ['0.350', '0.350'],
            'decimal corto' => ['1.5', '1.5'],
            'miles argentinos' => ['23.000', '23000'],
            'miles y decimales' => ['23.000,50', '23000.50'],
            'varios puntos de miles' => ['1.234.567', '1234567'],
            'espacios' => [' 400 ', '400'],
            'entero' => [23000, '23000'],
            'float' => [0.35, '0.35'],
            'vacío' => ['', null],
            'texto' => ['abc', null],
            'notación científica' => ['1e3', null],
            'null' => [null, null],
        ];
    }

    #[Test]
    #[DataProvider('inputs')]
    public function it_parses_what_the_user_types(mixed $input, ?string $expected): void
    {
        $parsed = Decimal::parse($input);

        $expected === null
            ? $this->assertNull($parsed)
            : $this->assertSame($expected, (string) $parsed);
    }

    #[Test]
    public function it_formats_with_local_separators(): void
    {
        $this->assertSame('42.145', Decimal::format('42144.704', 0));
        $this->assertSame('42.144,70', Decimal::format('42144.704', 2));
        $this->assertSame('1.234.567,89', Decimal::format('1234567.891', 2));
        $this->assertSame('0,35', Decimal::format('0.3500', 4, trimZeros: true));
        $this->assertSame('-1.000', Decimal::format('-1000', 0));
        $this->assertSame('0', Decimal::format('-0.001', 0));
        $this->assertSame('—', Decimal::format('abc', 2));
    }

    #[Test]
    public function it_tells_how_an_ambiguous_entry_will_be_read(): void
    {
        // Lo que se escribe distinto de la forma canónica se explica; lo canónico, no.
        $this->assertSame('23000', Decimal::interpretation('23.000'));   // el punto es separador de miles
        $this->assertSame('1,5', Decimal::interpretation('1.5'));       // un punto con otra cantidad de cifras es decimal
        $this->assertSame('1234,5', Decimal::interpretation('1.234,5'));
        $this->assertSame('0,35', Decimal::interpretation('0.35'));

        $this->assertNull(Decimal::interpretation('23000'));
        $this->assertNull(Decimal::interpretation('0,35'));
        $this->assertNull(Decimal::interpretation(''));
        $this->assertNull(Decimal::interpretation('abc'));
        $this->assertNull(Decimal::interpretation(null));
    }

    #[Test]
    public function input_format_round_trips_without_ambiguity(): void
    {
        foreach (['23000.00', '0.3500', '277', '1500', '0.1'] as $value) {
            $this->assertTrue(
                Decimal::parse(Decimal::forInput($value))->isEqualTo($value),
                "forInput({$value}) no vuelve al mismo número"
            );
        }

        $this->assertSame('23000', Decimal::forInput('23000.00'));
        $this->assertSame('0,35', Decimal::forInput('0.3500'));
    }
}
