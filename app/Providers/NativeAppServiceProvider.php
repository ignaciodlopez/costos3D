<?php

namespace App\Providers;

use App\Actions\DetectSystemTimezone;
use App\Events\CheckForUpdatesRequested;
use Illuminate\Support\Facades\Log;
use Native\Desktop\Contracts\ProvidesPhpIni;
use Native\Desktop\Facades\Menu;
use Native\Desktop\Facades\Window;
use Throwable;

class NativeAppServiceProvider implements ProvidesPhpIni
{
    /**
     * Se ejecuta una vez que la app de escritorio arrancó (después de las migraciones).
     */
    public function boot(): void
    {
        $this->registerMenu();

        Window::open()
            ->title('Costos3D · Costos de impresión 3D')
            ->width(1200)
            ->height(800)
            ->minWidth(800)
            ->minHeight(600)
            ->showDevTools(false)
            // Mismo color que el fondo del tema oscuro: la ventana no parpadea en blanco al abrir ni al navegar.
            ->backgroundColor('#14171b')
            // La app no muestra sitios externos: la ventana no puede salir de ella.
            ->preventLeaveDomain()
            ->rememberState();

        $this->safely(fn () => app(DetectSystemTimezone::class)());
    }

    private function registerMenu(): void
    {
        $help = Menu::make(
            Menu::label('Buscar actualizaciones')
                ->event(CheckForUpdatesRequested::class)
                ->visible((bool) config('nativephp.updater.enabled')),
            Menu::separator(),
            Menu::label('Costos3D v'.config('nativephp.version'))->disabled(),
        )->label('Ayuda');

        Menu::create(
            Menu::make(
                Menu::route('calculator', 'Nueva cotización', 'CmdOrCtrl+N'),
                Menu::route('quotes.index', 'Historial', 'CmdOrCtrl+H'),
                Menu::separator(),
                Menu::route('backup', 'Copia de seguridad…'),
                Menu::separator(),
                Menu::quit('Salir'),
            )->label('Archivo'),
            Menu::make(
                Menu::route('printers', 'Impresoras'),
                Menu::route('filaments', 'Filamentos'),
                Menu::separator(),
                Menu::route('settings', 'Configuración', 'CmdOrCtrl+,'),
            )->label('Datos'),
            Menu::edit('Editar'),
            Menu::make(
                Menu::reload('Recargar'),
                Menu::fullscreen('Pantalla completa'),
                Menu::separator(),
                Menu::devTools('Herramientas de desarrollo'),
            )->label('Ver'),
            $help,
        );
    }

    /** Una falla en algo accesorio no debe impedir que la app arranque. */
    private function safely(callable $callback): void
    {
        try {
            $callback();
        } catch (Throwable $e) {
            Log::warning('Falló una tarea de arranque.', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Directivas de php.ini para el PHP incluido en la app.
     *
     * @return array<string, string>
     */
    public function phpIni(): array
    {
        return [
            'memory_limit' => '512M',
        ];
    }
}
