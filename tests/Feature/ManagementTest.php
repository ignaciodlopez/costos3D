<?php

namespace Tests\Feature;

use App\Livewire\FilamentManager;
use App\Livewire\PrinterManager;
use App\Livewire\Quotes;
use App\Livewire\SettingsForm;
use App\Models\Filament;
use App\Models\Printer;
use App\Models\Quote;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ManagementTest extends TestCase
{
    use RefreshDatabase;

    private function makeQuote(array $attrs = []): Quote
    {
        return Quote::create(array_merge([
            'part_name' => 'Soporte', 'client' => 'Juan', 'printer_name' => 'Artillery', 'filament_name' => 'PLA genérico',
            'weight_grams' => 400, 'minutes' => 960,
            'power_kw' => 0.35, 'price_per_kg' => 23000, 'kwh_price' => 277,
            'amortization_pct' => 40, 'other_pct' => 40, 'profit_pct' => 100,
            'energy_cost' => 1551.2, 'material_cost' => 9200, 'base_cost' => 10751.2,
            'with_amortization' => 15051.68, 'with_other' => 21072.352, 'final_price' => 42144.704,
        ], $attrs));
    }

    #[Test]
    public function all_pages_render(): void
    {
        $quote = $this->makeQuote();

        foreach (['/', '/cotizaciones', '/cotizaciones/'.$quote->id, '/impresoras', '/filamentos', '/configuracion'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    #[Test]
    public function printers_can_be_created_edited_and_deleted(): void
    {
        Livewire::test(PrinterManager::class)
            ->call('create')
            ->set('name', 'Ender 3')
            ->set('power_kw', '0,27')
            ->call('save')
            ->assertHasNoErrors();

        $printer = Printer::where('name', 'Ender 3')->firstOrFail();
        $this->assertEqualsWithDelta(0.27, $printer->power_kw, 1e-9);

        Livewire::test(PrinterManager::class)
            ->call('edit', $printer->id)
            ->set('name', 'Ender 3 V2')
            ->call('save');
        $this->assertSame('Ender 3 V2', $printer->fresh()->name);

        Livewire::test(PrinterManager::class)->call('delete', $printer->id);
        $this->assertNull($printer->fresh());
    }

    #[Test]
    public function printer_validation(): void
    {
        Livewire::test(PrinterManager::class)
            ->call('create')
            ->set('power_kw', 'abc')
            ->call('save')
            ->assertHasErrors(['name' => 'required', 'power_kw' => 'numeric']);
    }

    #[Test]
    public function filaments_can_be_created_and_toggled(): void
    {
        Livewire::test(FilamentManager::class)
            ->call('create')
            ->set('name', 'PETG Rojo')
            ->set('type', 'PETG')
            ->set('price_per_kg', '30000')
            ->call('save')
            ->assertHasNoErrors();

        $filament = Filament::where('name', 'PETG Rojo')->firstOrFail();
        $this->assertNull($filament->brand);

        Livewire::test(FilamentManager::class)->call('toggle', $filament->id);
        $this->assertFalse($filament->fresh()->active);
    }

    #[Test]
    public function deleting_a_filament_keeps_its_quotes(): void
    {
        $filament = Filament::firstOrFail();
        $quote = $this->makeQuote(['filament_id' => $filament->id]);

        Livewire::test(FilamentManager::class)->call('delete', $filament->id);

        $this->assertNull($quote->fresh()->filament_id);
        $this->assertSame('PLA genérico', $quote->fresh()->filament_name);
    }

    #[Test]
    public function settings_are_saved(): void
    {
        Livewire::test(SettingsForm::class)
            ->set('kwh_price', '150,5')
            ->set('profit_pct', '50')
            ->set('decimals', '2')
            ->call('save')
            ->assertHasNoErrors();

        Setting::flushCache();
        $this->assertSame('150.5', Setting::get('kwh_price'));
        $this->assertSame('50', Setting::get('profit_pct'));
        $this->assertSame('$ 1.234,57', money(1234.567));
    }

    #[Test]
    public function settings_validation(): void
    {
        Livewire::test(SettingsForm::class)
            ->set('kwh_price', '')
            ->set('timezone', 'Marte/Base')
            ->call('save')
            ->assertHasErrors(['kwh_price' => 'required', 'timezone' => 'timezone']);
    }

    #[Test]
    public function history_can_be_searched_and_deleted(): void
    {
        $this->makeQuote(['part_name' => 'Maceta', 'client' => 'Ana']);
        $keep = $this->makeQuote(['part_name' => 'Llavero', 'client' => 'Luis']);

        Livewire::test(Quotes\Index::class)
            ->assertSee('Maceta')
            ->assertSee('Llavero')
            ->set('search', 'Ana')
            ->assertSee('Maceta')
            ->assertDontSee('Llavero');

        Livewire::test(Quotes\Index::class)->call('delete', $keep->id);
        $this->assertSame(1, Quote::count());
    }

    #[Test]
    public function history_exports_csv_outside_the_desktop_app(): void
    {
        $this->makeQuote();

        Livewire::test(Quotes\Index::class)
            ->call('exportCsv')
            ->assertFileDownloaded('cotizaciones-'.now()->format('Y-m-d').'.csv');
    }

    #[Test]
    public function quote_pdf_is_generated(): void
    {
        $quote = $this->makeQuote(['part_name' => 'Soporte auriculares']);

        Livewire::test(Quotes\Show::class, ['quote' => $quote])
            ->call('exportPdf', true)
            ->assertFileDownloaded('cotizacion-0001-soporte-auriculares-detalle.pdf');

        Livewire::test(Quotes\Show::class, ['quote' => $quote])
            ->call('exportPdf', false)
            ->assertFileDownloaded('cotizacion-0001-soporte-auriculares.pdf');
    }

    #[Test]
    public function a_quote_can_be_deleted_from_its_page(): void
    {
        $quote = $this->makeQuote();

        Livewire::test(Quotes\Show::class, ['quote' => $quote])
            ->call('delete')
            ->assertRedirect(route('quotes.index'));

        $this->assertSame(0, Quote::count());
    }
}
