<?php

namespace Tests\Feature;

use App\Enums\SettingKey;
use App\Livewire\Calculator;
use App\Livewire\FilamentManager;
use App\Livewire\PrinterManager;
use App\Livewire\Quotes;
use App\Livewire\SettingsForm;
use App\Models\Filament;
use App\Models\Printer;
use App\Models\Quote;
use App\Models\Setting;
use App\Support\QuoteDraft;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

/**
 * Recorrido de trabajo de la cotización: borrador, valores del perfil frente a
 * valores modificados, selección recordada, guardado seguro e historial intacto.
 */
class QuoteWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function filledCalculator(): Testable
    {
        return Livewire::test(Calculator::class)
            ->set('partName', 'Engranaje')
            ->set('weightGrams', '400')
            ->set('hours', '16')
            ->set('mins', '0');
    }

    // Borrador ------------------------------------------------------------------

    #[Test]
    public function the_draft_survives_leaving_and_returning_to_the_calculator(): void
    {
        $this->filledCalculator()->set('client', 'Ana');

        Livewire::test(Calculator::class)
            ->assertSet('partName', 'Engranaje')
            ->assertSet('weightGrams', '400')
            ->assertSet('hours', '16')
            ->assertSet('client', 'Ana')
            ->assertSee('Borrador sin guardar');
    }

    #[Test]
    public function an_untouched_calculator_leaves_no_draft(): void
    {
        Livewire::test(Calculator::class);

        $this->assertFalse(QuoteDraft::exists());
    }

    #[Test]
    public function saving_or_starting_over_discards_the_draft(): void
    {
        $this->filledCalculator()->call('save');
        $this->assertFalse(QuoteDraft::exists());

        $this->filledCalculator()->call('newQuote');
        $this->assertFalse(QuoteDraft::exists());

        Livewire::test(Calculator::class)->assertSet('partName', '');
    }

    #[Test]
    public function only_modified_reference_values_stay_in_the_draft(): void
    {
        $this->filledCalculator()->set('powerKw', '0,5');

        // Cambia el precio del filamento en su perfil mientras tanto.
        Filament::query()->update(['price_per_kg' => 31000]);

        Livewire::test(Calculator::class)
            ->assertSet('powerKw', '0,5')          // ajustado a mano: se conserva
            ->assertSet('pricePerKg', '31000');    // sin tocar: toma el valor actual del perfil
    }

    #[Test]
    public function a_draft_without_profile_keeps_the_manual_values(): void
    {
        $this->filledCalculator()->set('printerId', null)->set('powerKw', '0,2');

        Livewire::test(Calculator::class)
            ->assertSet('printerId', null)
            ->assertSet('powerKw', '0,2');
    }

    // Perfil frente a modificación ------------------------------------------------

    #[Test]
    public function changed_values_are_flagged_and_can_be_restored(): void
    {
        $component = Livewire::test(Calculator::class);
        $this->assertFalse($component->instance()->isModified('powerKw'));

        $component->set('powerKw', '0,5')
            ->assertSee('Modificado')
            ->assertSee('Original: 0,35 kW');
        $this->assertTrue($component->instance()->isModified('powerKw'));

        // "0,350" es el mismo valor que el del perfil: no cuenta como modificación.
        $component->set('powerKw', '0,350');
        $this->assertFalse($component->instance()->isModified('powerKw'));

        $component->set('powerKw', '0,5')->call('restoreField', 'powerKw')->assertSet('powerKw', '0,35');
    }

    #[Test]
    public function restoring_only_works_for_the_known_fields(): void
    {
        Livewire::test(Calculator::class)
            ->set('partName', 'Intacta')
            ->call('restoreField', 'partName')
            ->assertSet('partName', 'Intacta');
    }

    #[Test]
    public function the_last_printer_and_filament_used_are_remembered(): void
    {
        $printer = Printer::factory()->create(['name' => 'Zeta', 'power_kw' => '0.2']);
        $filament = Filament::factory()->create(['name' => 'ZZ PETG', 'price_per_kg' => 28000]);

        Livewire::test(Calculator::class)
            ->set('printerId', $printer->id)
            ->set('filamentId', $filament->id);

        Livewire::test(Calculator::class)
            ->assertSet('printerId', $printer->id)
            ->assertSet('powerKw', '0,2')
            ->assertSet('filamentId', $filament->id)
            ->assertSet('pricePerKg', '28000');
    }

    #[Test]
    public function a_remembered_profile_that_is_now_inactive_is_replaced_by_an_active_one(): void
    {
        $printer = Printer::factory()->create(['name' => 'Zeta']);
        Setting::set(SettingKey::LastPrinterId, (string) $printer->id);
        $printer->update(['active' => false]);

        Livewire::test(Calculator::class)->assertSet('printerId', Printer::query()->active()->value('id'));
    }

    // Tiempo y resultado incompleto ---------------------------------------------------

    #[Test]
    public function fractional_hours_are_not_accepted_as_a_time(): void
    {
        Livewire::test(Calculator::class)
            ->set('weightGrams', '100')
            ->set('hours', '1,5')
            ->assertHasErrors('hours')
            ->assertSee('Todavía no hay un precio.')
            ->assertSee('falta: tiempo de impresión');
    }

    #[Test]
    public function the_result_is_not_shown_while_data_is_missing(): void
    {
        Livewire::test(Calculator::class)
            ->set('weightGrams', '400')
            ->assertDontSee('Cómo se calcula')
            ->set('hours', '16')
            ->assertSee('Cómo se calcula');
    }

    // Guardado seguro -------------------------------------------------------------------

    #[Test]
    public function saving_twice_creates_a_single_quote(): void
    {
        $component = $this->filledCalculator()->call('save');
        $component->call('save');

        $this->assertSame(1, Quote::count());
    }

    #[Test]
    public function a_failed_save_keeps_the_data_and_tells_the_user(): void
    {
        // CreateQuote es final: se simula la falla de escritura desde el modelo.
        Quote::creating(fn () => throw new RuntimeException('disco lleno'));

        $this->filledCalculator()
            ->call('save')
            ->assertNoRedirect()
            ->assertDispatched('notify')
            ->assertSet('partName', 'Engranaje')
            ->assertSet('weightGrams', '400');

        $this->assertSame(0, Quote::count());
        $this->assertTrue(QuoteDraft::exists(), 'El borrador sigue disponible para reintentar.');
    }

    // Recotizar ---------------------------------------------------------------------------

    #[Test]
    public function requoting_replaces_the_draft_and_does_not_change_the_original(): void
    {
        $original = Quote::factory()->piece(120, 135)->create(['part_name' => 'Vieja']);
        $this->filledCalculator();

        Livewire::test(Quotes\Show::class, ['quote' => $original])->call('requote');

        Livewire::test(Calculator::class)
            ->assertSet('partName', 'Vieja')
            ->assertSet('fromQuoteId', $original->id)
            ->assertSee('Partís de la cotización N° '.$original->number());

        $this->assertSame(135, $original->fresh()->minutes);
    }

    // Historial íntegro -----------------------------------------------------------------------

    #[Test]
    public function a_saved_quote_keeps_its_values_after_rates_and_profiles_change(): void
    {
        $quote = Quote::factory()->create();

        Setting::set(SettingKey::KwhPrice, '9999');
        Setting::set(SettingKey::ProfitPct, '500');
        Printer::query()->update(['power_kw' => 9]);

        $this->get(route('quotes.show', $quote))
            ->assertOk()
            ->assertSee('$ 42.145')
            ->assertSee('0,35 kW')
            ->assertSee('$ 277,00 por kWh')
            ->assertSee('Equivale a 50 % del precio de venta');
    }

    #[Test]
    public function the_detail_returns_to_the_history_with_its_filters(): void
    {
        $quote = Quote::factory()->create();

        $this->withHeader('referer', url('/cotizaciones?q=abc&page=2'))
            ->get(route('quotes.show', $quote))
            ->assertSee('cotizaciones?q=abc&amp;page=2', false);
    }

    #[Test]
    public function the_back_link_ignores_other_pages_and_other_sites(): void
    {
        $quote = Quote::factory()->create();

        $this->withHeader('referer', 'https://otro-sitio.example/cotizaciones?q=x')
            ->get(route('quotes.show', $quote))
            ->assertDontSee('otro-sitio.example')
            ->assertSee(route('quotes.index'));

        $this->withHeader('referer', url('/impresoras'))
            ->get(route('quotes.show', $quote))
            ->assertDontSee('<a href="'.url('/impresoras').'" wire:navigate class="link mb-2', false);
    }

    #[Test]
    public function the_history_goes_back_a_page_when_the_last_quote_of_a_page_is_deleted(): void
    {
        Quote::factory()->count(16)->create();
        $last = Quote::query()->oldest('id')->first();

        Livewire::withQueryParams(['page' => 2])
            ->test(Quotes\Index::class)
            ->call('delete', $last->id)
            ->assertSet('paginators.page', 1)
            ->assertViewHas('total', 15);
    }

    // Catálogos ------------------------------------------------------------------------------------

    #[Test]
    public function printer_names_cannot_be_repeated(): void
    {
        Livewire::test(PrinterManager::class)
            ->call('create')
            ->set('form.name', 'Artillery')
            ->set('form.power_kw', '0,3')
            ->call('save')
            ->assertHasErrors(['form.name'])
            ->assertSee('Ya tenés una impresora con ese nombre.');

        // Editar sin cambiar el nombre sí está permitido.
        $printer = Printer::firstOrFail();
        Livewire::test(PrinterManager::class)
            ->call('edit', $printer->id)
            ->set('form.power_kw', '0,4')
            ->call('save')
            ->assertHasNoErrors();
    }

    #[Test]
    public function the_same_filament_name_is_allowed_for_different_brands(): void
    {
        Filament::factory()->create(['name' => 'PLA negro', 'brand' => 'Grilon3']);

        Livewire::test(FilamentManager::class)
            ->call('create')
            ->set('form.name', 'PLA negro')
            ->set('form.brand', 'Printalot')
            ->set('form.price_per_kg', '25000')
            ->call('save')
            ->assertHasNoErrors();

        Livewire::test(FilamentManager::class)
            ->call('create')
            ->set('form.name', 'PLA negro')
            ->set('form.brand', 'Grilon3')
            ->set('form.price_per_kg', '25000')
            ->call('save')
            ->assertHasErrors(['form.name']);
    }

    #[Test]
    public function the_delete_confirmation_explains_the_effect_on_saved_quotes(): void
    {
        $printer = Printer::firstOrFail();
        Quote::factory()->count(2)->create(['printer_id' => $printer->id]);

        Livewire::test(PrinterManager::class)
            // El mensaje viaja como cadena JS (@js), que escapa los acentos.
            ->assertSee('Se us\\u00f3 en 2 cotizaciones', false)
            ->assertSee('desactivala');
    }

    #[Test]
    public function catalog_changes_are_announced_without_leaving_the_screen(): void
    {
        Livewire::test(PrinterManager::class)
            ->call('create')
            ->set('form.name', 'Ender 3')
            ->set('form.power_kw', '0,27')
            ->call('save')
            ->assertSet('showForm', false)
            ->assertDispatched('notify');
    }

    // Configuración ------------------------------------------------------------------------------------

    #[Test]
    public function saved_settings_are_normalized_and_announced(): void
    {
        Livewire::test(SettingsForm::class)
            ->set('kwh_price', '1.5')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('kwh_price', '1,5')
            ->assertDispatched('saved')
            ->assertDispatched('notify');

        $this->assertSame('1.5', Setting::get(SettingKey::KwhPrice));
    }
}
