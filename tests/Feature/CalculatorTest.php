<?php

namespace Tests\Feature;

use App\Livewire\Calculator;
use App\Livewire\Quotes;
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
            ->assertSee('Nueva cotización')
            ->assertSee('Artillery')
            ->assertSee('PLA genérico');

        Livewire::test(Calculator::class)
            ->assertSet('powerKw', '0,35')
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
    public function it_accepts_comma_and_thousands_separators(): void
    {
        Livewire::test(Calculator::class)
            ->set('powerKw', '0,35')
            ->set('pricePerKg', '23.000')
            ->set('weightGrams', '400')
            ->set('hours', '16')
            ->assertSee('$ 42.145');
    }

    #[Test]
    public function selecting_a_printer_and_filament_fills_their_values(): void
    {
        $printer = Printer::factory()->create(['power_kw' => '0.27']);
        $filament = Filament::factory()->create(['price_per_kg' => 30000]);

        Livewire::test(Calculator::class)
            ->set('printerId', $printer->id)
            ->assertSet('powerKw', '0,27')
            ->set('filamentId', $filament->id)
            ->assertSet('pricePerKg', '30000');
    }

    #[Test]
    public function choosing_manual_keeps_the_typed_values(): void
    {
        Livewire::test(Calculator::class)
            ->set('printerId', null)
            ->assertSet('printerId', null)
            ->assertSet('powerKw', '0,35')
            ->set('powerKw', '0,5')
            ->set('weightGrams', '100')
            ->set('hours', '1')
            ->assertSee('0,5 kWh × ');
    }

    #[Test]
    public function it_saves_a_quote_with_a_snapshot_of_the_parameters(): void
    {
        Livewire::test(Calculator::class)
            ->set('weightGrams', '400')
            ->set('hours', '16')
            ->set('mins', '0')
            ->set('partName', '  Soporte  ')
            ->set('client', 'Juan')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('quotes.show', 1));

        $quote = Quote::firstOrFail();
        $this->assertSame('Soporte', $quote->part_name);
        $this->assertSame('Juan', $quote->client);
        $this->assertNull($quote->notes);
        $this->assertSame('Artillery', $quote->printer_name);
        $this->assertSame(960, $quote->minutes);
        $this->assertSame('0.3500', $quote->power_kw);
        $this->assertSame('10751.2000', $quote->base_cost);
        $this->assertSame('42144.7040', $quote->final_price);

        // Cambiar precios después no altera la cotización guardada.
        Filament::query()->update(['price_per_kg' => 99999]);
        $this->assertSame('42144.7040', $quote->fresh()->final_price);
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
    public function invalid_numbers_show_a_validation_error(): void
    {
        Livewire::test(Calculator::class)
            ->set('partName', 'Pieza')
            ->set('weightGrams', 'abc')
            ->set('hours', '1')
            ->call('save')
            ->assertHasErrors('weightGrams')
            ->assertSee('Escribí un número.');
    }

    #[Test]
    public function negative_values_show_no_result(): void
    {
        Livewire::test(Calculator::class)
            ->set('weightGrams', '-5')
            ->set('hours', '1')
            ->assertSee('Todavía no hay un precio.')
            ->assertSee('falta: peso');
    }

    #[Test]
    public function requoting_loads_the_piece_with_current_prices(): void
    {
        $quote = Quote::factory()->piece(120, 135)->create([
            'part_name' => 'Vieja',
            'printer_id' => Printer::firstOrFail()->id,
            'filament_id' => Filament::firstOrFail()->id,
            'price_per_kg' => '10000.00', // precio de ese momento
        ]);

        Livewire::test(Quotes\Show::class, ['quote' => $quote])
            ->call('requote')
            ->assertRedirect(route('calculator'));

        Livewire::test(Calculator::class)
            ->assertSet('partName', 'Vieja')
            ->assertSet('weightGrams', '120')
            ->assertSet('hours', '2')
            ->assertSet('mins', '15')
            ->assertSet('pricePerKg', '23000'); // precio actual, no el de la cotización
    }

    #[Test]
    public function requoting_a_quote_whose_filament_was_deleted_uses_the_saved_price(): void
    {
        $filament = Filament::factory()->create();
        $quote = Quote::factory()->create(['filament_id' => $filament->id, 'price_per_kg' => '31500.00']);
        $filament->delete();

        Livewire::test(Quotes\Show::class, ['quote' => $quote])->call('requote');

        Livewire::test(Calculator::class)
            ->assertSet('filamentId', null)
            ->assertSet('pricePerKg', '31500');
    }
}
