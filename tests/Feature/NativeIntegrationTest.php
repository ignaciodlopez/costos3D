<?php

namespace Tests\Feature;

use App\Actions\DetectSystemTimezone;
use App\Contracts\SaveFileDialog;
use App\Enums\SettingKey;
use App\Events\CheckForUpdatesRequested;
use App\Livewire\Quotes;
use App\Models\Quote;
use App\Models\Setting;
use App\Providers\NativeAppServiceProvider;
use App\Support\InstallationKey;
use App\Support\WindowsTimezone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Native\Desktop\Events\AutoUpdater\UpdateDownloaded;
use Native\Desktop\Events\AutoUpdater\UpdateNotAvailable;
use Native\Desktop\Facades\System;
use Native\Desktop\Facades\Window;
use Native\Desktop\Windows\Window as NativeWindow;
use PHPUnit\Framework\Attributes\Test;
use Tests\Fakes\FakeSaveFileDialog;
use Tests\TestCase;

/**
 * Funciones que solo existen dentro de la app de escritorio.
 * Las llamadas a Electron se interceptan con Http::fake() y los fakes de NativePHP.
 */
class NativeIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private FakeSaveFileDialog $dialog;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dialog = new FakeSaveFileDialog;
        $this->app->instance(SaveFileDialog::class, $this->dialog);
    }

    private function runningNatively(): void
    {
        config(['nativephp-internal.running' => true]);
    }

    #[Test]
    public function pdf_is_rendered_by_chromium_and_saved_with_the_native_dialog(): void
    {
        $this->runningNatively();
        Http::fake(['*system/print-to-pdf' => Http::response(['result' => base64_encode('%PDF-chromium')])]);
        $quote = Quote::factory()->create(['part_name' => 'Engranaje']);
        $this->dialog->answer = $path = tempnam(sys_get_temp_dir(), 'pdf');

        Livewire::test(Quotes\Show::class, ['quote' => $quote])
            ->call('exportPdf', true)
            ->assertDispatched('notify');

        $this->assertSame('%PDF-chromium', file_get_contents($path));
        $this->assertSame('cotizacion-0001-engranaje-detalle.pdf', $this->dialog->askedFor);
        $this->assertSame($path, $this->dialog->revealed);
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'system/print-to-pdf')
            && str_contains(base64_decode($r['html']), 'Engranaje')
            && $r['settings']['printBackground'] === true);

        @unlink($path);
    }

    #[Test]
    public function cancelling_the_save_dialog_does_nothing(): void
    {
        $this->runningNatively();
        Http::fake(['*system/print-to-pdf' => Http::response(['result' => base64_encode('%PDF')])]);
        $quote = Quote::factory()->create();
        $this->dialog->answer = null;

        Livewire::test(Quotes\Show::class, ['quote' => $quote])
            ->call('exportPdf')
            ->assertNoRedirect();

        $this->assertNull($this->dialog->revealed);
    }

    #[Test]
    public function csv_is_saved_with_the_native_dialog(): void
    {
        $this->runningNatively();
        Quote::factory()->create(['part_name' => 'Maceta, grande']);
        $this->dialog->answer = $path = tempnam(sys_get_temp_dir(), 'csv');

        Livewire::test(Quotes\Index::class)->call('exportCsv');

        $csv = (string) file_get_contents($path);
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('Maceta, grande', $csv);
        $this->assertStringContainsString('42144,704', $csv);

        @unlink($path);
    }

    #[Test]
    public function boot_opens_the_window_and_registers_the_menu(): void
    {
        // Http::fake() primero: el cliente de NativePHP arma su request al crearse.
        Http::fake();
        // El fake de NativePHP necesita saber qué ventana devolver al abrir.
        Window::fake()->alwaysReturnWindows([new NativeWindow('main')]);
        System::shouldReceive('timezone')->andReturn('America/Argentina/Cordoba');

        (new NativeAppServiceProvider)->boot();

        Window::assertOpened('main');
        Http::assertSent(function (Request $r) {
            if (! str_ends_with($r->url(), '/menu')) {
                return false;
            }
            $labels = collect($r['items'])->pluck('label')->all();

            return $labels === ['Archivo', 'Datos', 'Editar', 'Ver', 'Ayuda'];
        });
        $this->assertSame('America/Argentina/Cordoba', Setting::timezone());
    }

    #[Test]
    public function the_system_timezone_is_detected_only_once(): void
    {
        System::shouldReceive('timezone')->once()->andReturn('America/Santiago');

        app(DetectSystemTimezone::class)();
        app(DetectSystemTimezone::class)(); // no vuelve a consultar ni a pisar

        $this->assertSame('America/Santiago', Setting::timezone());
    }

    #[Test]
    public function a_timezone_chosen_by_the_user_is_not_overwritten(): void
    {
        Setting::set(SettingKey::Timezone, 'Europe/Madrid');
        Setting::set(SettingKey::TimezoneLocked, '1');
        System::shouldReceive('timezone')->never();

        app(DetectSystemTimezone::class)();

        $this->assertSame('Europe/Madrid', Setting::timezone());
    }

    #[Test]
    public function an_unknown_system_timezone_keeps_the_default_and_retries_later(): void
    {
        System::shouldReceive('timezone')->andReturn('Hora estándar de Marte');

        app(DetectSystemTimezone::class)();

        $this->assertSame('America/Argentina/Buenos_Aires', Setting::timezone());
        $this->assertSame('0', Setting::get(SettingKey::TimezoneLocked));
    }

    #[Test]
    public function the_silent_utc_fallback_is_resolved_with_tzutil(): void
    {
        // NativePHP devuelve "UTC" cuando no encuentra tzutil en el PATH.
        System::shouldReceive('timezone')->andReturn('UTC');
        $this->windowsTimezone('Argentina Standard Time');

        app(DetectSystemTimezone::class)();

        $this->assertSame('America/Argentina/Buenos_Aires', Setting::timezone());
        $this->assertSame('1', Setting::get(SettingKey::TimezoneLocked));
    }

    #[Test]
    public function utc_is_not_trusted_when_windows_cannot_confirm_it(): void
    {
        Setting::set(SettingKey::Timezone, 'America/Santiago');
        System::shouldReceive('timezone')->andReturn('UTC');
        $this->windowsTimezone(null);

        app(DetectSystemTimezone::class)();

        $this->assertSame('America/Santiago', Setting::timezone());
        $this->assertSame('0', Setting::get(SettingKey::TimezoneLocked));
    }

    #[Test]
    public function utc_is_accepted_when_windows_really_uses_it(): void
    {
        System::shouldReceive('timezone')->andReturn('UTC');
        $this->windowsTimezone('UTC');

        app(DetectSystemTimezone::class)();

        $this->assertSame('Etc/UTC', Setting::timezone());
        $this->assertSame('1', Setting::get(SettingKey::TimezoneLocked));
    }

    private function windowsTimezone(?string $name): void
    {
        $this->app->instance(WindowsTimezone::class, new class($name) extends WindowsTimezone
        {
            public function __construct(private readonly ?string $fixed) {}

            public function name(): ?string
            {
                return $this->fixed;
            }
        });
    }

    #[Test]
    public function each_installation_gets_its_own_encryption_key(): void
    {
        $storage = sys_get_temp_dir().DIRECTORY_SEPARATOR.'costos3d-key-'.uniqid();
        config(['nativephp-internal.storage_path' => $storage, 'app.key' => 'base64:compartida']);

        InstallationKey::apply();
        $first = config('app.key');

        $this->assertStringStartsWith('base64:', $first);
        $this->assertNotSame('base64:compartida', $first);
        $this->assertSame(32, strlen(base64_decode(substr($first, 7))));

        InstallationKey::apply();
        $this->assertSame($first, config('app.key'), 'La clave se reutiliza en los siguientes arranques');

        file_put_contents($storage.'/app/installation.key', 'basura');
        InstallationKey::apply();
        $this->assertNotSame('basura', config('app.key'), 'Una clave dañada se regenera');

        File::deleteDirectory($storage);
    }

    #[Test]
    public function outside_the_desktop_app_the_env_key_is_used(): void
    {
        config(['nativephp-internal.storage_path' => null, 'app.key' => 'base64:del-env']);

        InstallationKey::apply();

        $this->assertSame('base64:del-env', config('app.key'));
    }

    #[Test]
    public function a_manual_update_check_reports_when_there_is_nothing_new(): void
    {
        Http::fake();

        event(new CheckForUpdatesRequested);
        event(new UpdateNotAvailable('1.0.0', [], '2026-12-21'));

        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'auto-updater/check-for-updates'));
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/notification')
            && $r['title'] === 'Costos3D está actualizado');
    }

    #[Test]
    public function automatic_checks_stay_silent_when_there_is_nothing_new(): void
    {
        Http::fake();

        event(new UpdateNotAvailable('1.0.0', [], '2026-12-21'));

        Http::assertNothingSent();
    }

    #[Test]
    public function a_downloaded_update_is_announced(): void
    {
        Http::fake();

        event(new UpdateDownloaded('C:/tmp/setup.exe', '1.1.0', [], '2026-12-21'));

        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/notification')
            && str_contains($r['body'] ?? $r['message'] ?? '', '1.1.0'));
    }
}
