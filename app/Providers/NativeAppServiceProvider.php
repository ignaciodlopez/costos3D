<?php

namespace App\Providers;

use Native\Desktop\Contracts\ProvidesPhpIni;
use Native\Desktop\Facades\Menu;
use Native\Desktop\Facades\Window;

class NativeAppServiceProvider implements ProvidesPhpIni
{
    /**
     * Se ejecuta una vez que la app de escritorio arrancó.
     */
    public function boot(): void
    {
        Menu::create(
            Menu::make(
                Menu::route('calculator', 'Nueva cotización', 'CmdOrCtrl+N'),
                Menu::route('quotes.index', 'Historial', 'CmdOrCtrl+H'),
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
        );

        Window::open()
            ->title('Costos3D · Costos de impresión 3D')
            ->width(1200)
            ->height(800)
            ->minWidth(960)
            ->minHeight(640)
            ->showDevTools(false)
            ->rememberState();
    }

    /**
     * Directivas de php.ini para el PHP incluido en la app.
     */
    public function phpIni(): array
    {
        return [
            'memory_limit' => '512M',
        ];
    }
}
