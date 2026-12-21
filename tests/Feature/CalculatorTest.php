<?php

namespace Tests\Feature;

use App\Livewire\Calculator;
use App\Models\Filament;
use App\Models\Printer;
use App\Models\Quote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CalculatorTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function the_page_renders_with_the_excel_defaults(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Calculadora de costos')
            ->assertSee('Artillery')
            ->assertSee('PLA genérico');

        Livewire::test(Calculator::class)
            ->assertSet('powerKw', '0.35')
            ->assertSet('pricePerKg', '23000')
            ->assertSet('kwhPrice', '277')
            ->assertSet('amortizationPct', '40')
            ->assertSet('otherPct', '40')
            ->assertSet('profitPct', '100');
    }

    #[Test]
    public function it_shows_the_same_result_as_the_spreadsheet(): void
    {
        Livewire::test(Calculator::class)
            ->set('weightGrams', '400')
            ->set('hours', '16')
            ->set('mins', '0')
            ->assertSee('$ 10.751')   // D20
            ->assertSee('$ 15.052')   // D21
            ->assertSee('$ 21.072')   // D22
            ->assertSee('$ 42.145');  // D23
    }

    #[Test]
    public function it_accepts_comma_as_decimal_separator(): void
    {
        Livewire::test(Calculator::class)
            ->set('powerKw', '0,35')
            ->set('weightGrams', '400')
            ->set('hours', '16')
            ->assertSee('$ 42.145');
    }

    #[Test]
    public function selecting_a_printer_and_filament_fills_their_values(): void
    {
        $printer = Printer::create(['name' => 'Ender 3', 'power_kw' => 0.27]);
        $filament = Filament::create(['name' => 'PETG Rojo', 'type' => 'PETG', 'price_per_kg' => 30000]);

        Livewire::test(Calculator::class)
            ->set('printerId', $printer->id)
            ->assertSet('powerKw', '0.27')
            ->set('filamentId', $filament->id)
            ->assertSet('pricePerKg', '30000');
    }

    #[Test]
    public function it_saves_a_quote_with_a_snapshot_of_the_parameters(): void
    {
        Livewire::test(Calculator::class)
            ->set('weightGrams', '400')
            ->set('hours', '16')
            ->set('mins', '0')
            ->set('partName', 'Soporte')
            ->set('client', 'Juan')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('quotes.show', 1));

        $quote = Quote::firstOrFail();
        $this->assertSame('Soporte', $quote->part_name);
        $this->assertSame('Juan', $quote->client);
        $this->assertSame('Artillery', $quote->printer_name);
        $this->assertSame(960, $quote->minutes);
        $this->assertEqualsWithDelta(0.35, $quote->power_kw, 1e-9);
        $this->assertEqualsWithDelta(10751.2, $quote->base_cost, 1e-6);
        $this->assertEqualsWithDelta(42144.704, $quote->final_price, 1e-6);

        // Cambiar precios después no altera la cotización guardada.
        Filament::query()->update(['price_per_kg' => 99999]);
        $this->assertEqualsWithDelta(42144.704, $quote->fresh()->final_price, 1e-6);
    }

    #[Test]
    public function saving_requires_a_name_and_a_time(): void
    {
        Livewire::test(Calculator::class)
            ->set('weightGrams', '400')
            ->call('save')
            ->assertHasErrors(['partName' => 'required'])
            ->set('partName', 'Pieza')
            ->call('save')
            ->assertHasErrors('hours');

        $this->assertSame(0, Quote::count());
    }

    #[Test]
    public function negative_values_show_no_result(): void
    {
        Livewire::test(Calculator::class)
            ->set('weightGrams', '-5')
            ->set('hours', '1')
            ->assertSee('Completá el peso');
    }

    #[Test]
    public function requoting_loads_the_piece_with_current_prices(): void
    {
        $filament = Filament::firstOrFail();
        $quote = Quote::create([
            'part_name' => 'Vieja', 'client' => 'Ana', 'printer_id' => Printer::first()->id, 'filament_id' => $filament->id,
            'weight_grams' => 120, 'minutes' => 135,
            'power_kw' => 0.35, 'price_per_kg' => 10000, 'kwh_price' => 100,
            'amortization_pct' => 40, 'other_pct' => 40, 'profit_pct' => 100,
            'energy_cost' => 1, 'material_cost' => 1, 'base_cost' => 1, 'with_amortization' => 1, 'with_other' => 1, 'final_price' => 1,
        ]);

        $this->get('/?desde='.$quote->id)->assertOk()->assertSee('Vieja');

        Livewire::withQueryParams(['desde' => $quote->id])
            ->test(Calculator::class)
            ->assertSet('partName', 'Vieja')
            ->assertSet('weightGrams', '120')
            ->assertSet('hours', '2')
            ->assertSet('mins', '15')
            ->assertSet('pricePerKg', '23000'); // precio actual, no el de la cotización
    }
}
