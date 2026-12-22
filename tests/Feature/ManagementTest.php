<?php

namespace Tests\Feature;

use App\Enums\SettingKey;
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

    #[Test]
    public function all_pages_render(): void
    {
        $quote = Quote::factory()->create();

        foreach (['/', '/cotizaciones', '/cotizaciones/'.$quote->id, '/impresoras', '/filamentos', '/configuracion', '/copia-de-seguridad'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    #[Test]
    public function missing_pages_show_the_spanish_error_page(): void
    {
        $this->get('/cotizaciones/999')->assertNotFound()->assertSee('No encontramos esa página');
    }

    #[Test]
    public function printers_can_be_created_edited_and_deleted(): void
    {
        Livewire::test(PrinterManager::class)
            ->call('create')
            ->set('form.name', 'Ender 3')
            ->set('form.power_kw', '0,27')
            ->call('save')
            ->assertHasNoErrors();

        $printer = Printer::where('name', 'Ender 3')->firstOrFail();
        $this->assertSame('0.2700', $printer->power_kw);

        Livewire::test(PrinterManager::class)
            ->call('edit', $printer->id)
            ->assertSet('form.power_kw', '0,27')
            ->set('form.name', 'Ender 3 V2')
            ->call('save');
        $this->assertSame('Ender 3 V2', $printer->fresh()->name);
        $this->assertSame(2, Printer::count()); // editó, no creó otra

        Livewire::test(PrinterManager::class)->call('delete', $printer->id);
        $this->assertNull($printer->fresh());
    }

    #[Test]
    public function printer_validation(): void
    {
        Livewire::test(PrinterManager::class)
            ->call('create')
            ->set('form.power_kw', 'abc')
            ->call('save')
            ->assertHasErrors(['form.name', 'form.power_kw'])
            ->assertSee('Este dato es obligatorio.')
            ->assertSee('Escribí un número.');

        Livewire::test(PrinterManager::class)
            ->call('create')
            ->set('form.name', 'X')
            ->set('form.power_kw', '-1')
            ->call('save')
            ->assertHasErrors('form.power_kw');
    }

    #[Test]
    public function filaments_can_be_created_and_toggled(): void
    {
        Livewire::test(FilamentManager::class)
            ->call('create')
            ->set('form.name', 'PETG Rojo')
            ->set('form.type', 'PETG')
            ->set('form.price_per_kg', '30.000')
            ->call('save')
            ->assertHasNoErrors();

        $filament = Filament::where('name', 'PETG Rojo')->firstOrFail();
        $this->assertNull($filament->brand);
        $this->assertSame('30000.00', $filament->price_per_kg);

        Livewire::test(FilamentManager::class)->call('toggle', $filament->id);
        $this->assertFalse($filament->fresh()->active);
    }

    #[Test]
    public function deleting_a_filament_keeps_its_quotes(): void
    {
        $filament = Filament::firstOrFail();
        $quote = Quote::factory()->create(['filament_id' => $filament->id, 'filament_name' => 'PLA genérico']);

        Livewire::test(FilamentManager::class)->call('delete', $filament->id);

        $this->assertNull($quote->fresh()->filament_id);
        $this->assertSame('PLA genérico', $quote->fresh()->filament_name);
    }

    #[Test]
    public function settings_are_saved(): void
    {
        Livewire::test(SettingsForm::class)
            ->assertSet('kwh_price', '277')
            ->set('kwh_price', '150,5')
            ->set('profit_pct', '50')
            ->set('decimals', '2')
            ->set('timezone', 'America/Santiago')
            ->call('save')
            ->assertHasNoErrors();

        Setting::flushCache();
        $this->assertSame('150.5', Setting::get(SettingKey::KwhPrice));
        $this->assertSame('50', Setting::get(SettingKey::ProfitPct));
        $this->assertSame('America/Santiago', Setting::timezone());
        $this->assertSame('1', Setting::get(SettingKey::TimezoneLocked));
        $this->assertSame('$ 1.234,57', money('1234.567'));
    }

    #[Test]
    public function settings_validation(): void
    {
        Livewire::test(SettingsForm::class)
            ->set('kwh_price', '')
            ->set('profit_pct', 'mucho')
            ->set('timezone', 'Marte/Base')
            ->call('save')
            ->assertHasErrors(['kwh_price' => 'required', 'profit_pct', 'timezone']);
    }

    #[Test]
    public function history_can_be_searched_and_deleted(): void
    {
        Quote::factory()->create(['part_name' => 'Maceta', 'client' => 'Ana']);
        $other = Quote::factory()->create(['part_name' => 'Llavero', 'client' => 'Luis']);

        Livewire::test(Quotes\Index::class)
            ->assertSee('Maceta')
            ->assertSee('Llavero')
            ->set('search', 'Ana')
            ->assertSee('Maceta')
            ->assertDontSee('Llavero');

        Livewire::test(Quotes\Index::class)->call('delete', $other->id);
        $this->assertSame(1, Quote::count());
    }

    #[Test]
    public function history_exports_csv_outside_the_desktop_app(): void
    {
        Quote::factory()->create();

        Livewire::test(Quotes\Index::class)
            ->call('exportCsv')
            ->assertFileDownloaded('cotizaciones-'.now()->format('Y-m-d').'.csv');
    }

    #[Test]
    public function quote_pdf_is_generated_with_dompdf_outside_the_desktop_app(): void
    {
        $quote = Quote::factory()->create(['part_name' => 'Soporte auriculares']);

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
        $quote = Quote::factory()->create();

        Livewire::test(Quotes\Show::class, ['quote' => $quote])
            ->call('delete')
            ->assertRedirect(route('quotes.index'));

        $this->assertSame(0, Quote::count());
    }
}
