<?php

namespace Tests\Feature;

use App\Enums\SettingKey;
use App\Livewire\Backup;
use App\Models\Filament;
use App\Models\Printer;
use App\Models\Quote;
use App\Models\Setting;
use App\Services\DatabaseBackup;
use App\Support\QuoteDraft;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

/**
 * Usa DatabaseMigrations (no RefreshDatabase) porque SQLite no permite
 * VACUUM ni ATTACH dentro de una transacción.
 */
class BackupTest extends TestCase
{
    use DatabaseMigrations;

    private function exportToFile(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'backup');
        file_put_contents($path, app(DatabaseBackup::class)->export());

        return $path;
    }

    #[Test]
    public function export_produces_a_sqlite_file(): void
    {
        $this->assertStringStartsWith("SQLite format 3\0", app(DatabaseBackup::class)->export());
    }

    #[Test]
    public function restore_brings_back_the_exported_data(): void
    {
        $printer = Printer::factory()->create(['name' => 'Prusa']);
        Quote::factory()->count(3)->create(['printer_id' => $printer->id]);
        Setting::set(SettingKey::ProfitPct, '75');
        $backup = $this->exportToFile();

        // Después de la copia, los datos cambian.
        Quote::query()->delete();
        Printer::query()->where('name', 'Prusa')->delete();
        Filament::factory()->create();
        Setting::set(SettingKey::ProfitPct, '10');

        $counts = app(DatabaseBackup::class)->restore($backup);

        $this->assertSame(3, $counts['quotes']);
        $this->assertSame(3, Quote::count());
        $this->assertSame(1, Filament::count());
        $this->assertTrue(Printer::where('name', 'Prusa')->exists());
        $this->assertSame($printer->id, Quote::first()->printer_id);
        $this->assertSame('75', Setting::get(SettingKey::ProfitPct));

        @unlink($backup);
    }

    #[Test]
    public function a_file_that_is_not_a_backup_is_rejected(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'bad');
        file_put_contents($path, 'esto no es una base de datos');
        Quote::factory()->create();

        try {
            app(DatabaseBackup::class)->restore($path);
            $this->fail('Debería haber rechazado el archivo.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('no es una copia', $e->getMessage());
        }

        $this->assertSame(1, Quote::count(), 'Los datos actuales no se tocan');
        @unlink($path);
    }

    #[Test]
    public function a_sqlite_file_from_another_app_is_rejected(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'other');
        @unlink($path);
        $pdo = new \PDO('sqlite:'.$path);
        $pdo->exec('CREATE TABLE contactos (id INTEGER PRIMARY KEY)');
        $pdo = null;

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('faltan');

        try {
            app(DatabaseBackup::class)->restore($path);
        } finally {
            @unlink($path);
        }
    }

    #[Test]
    public function the_backup_page_exports_and_restores(): void
    {
        Quote::factory()->create(['part_name' => 'Guardada']);
        $backup = $this->exportToFile();
        Quote::query()->delete();

        Livewire::test(Backup::class)
            ->call('export')
            ->assertFileDownloaded('costos3d-copia-'.now()->format('Y-m-d').'.sqlite');

        QuoteDraft::put(['partName' => 'Pendiente']);

        Livewire::test(Backup::class)
            ->set('file', UploadedFile::fake()->createWithContent('copia.sqlite', (string) file_get_contents($backup)))
            ->call('restore')
            ->assertHasNoErrors()
            ->assertDispatched('notify');

        $this->assertSame('Guardada', Quote::firstOrFail()->part_name);
        $this->assertFalse(QuoteDraft::exists(), 'El borrador usa ids de los datos anteriores: se descarta.');
        @unlink($backup);
    }

    #[Test]
    public function the_backup_page_shows_an_error_for_invalid_files(): void
    {
        Livewire::test(Backup::class)
            ->set('file', UploadedFile::fake()->createWithContent('foto.sqlite', 'no soy sqlite'))
            ->call('restore')
            ->assertHasErrors('file')
            ->assertSee('no es una copia de seguridad');
    }
}
