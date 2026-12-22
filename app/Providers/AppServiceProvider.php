<?php

namespace App\Providers;

use App\Contracts\SaveFileDialog;
use App\Listeners\HandleAppUpdates;
use App\Services\NativeSaveFileDialog;
use App\Support\InstallationKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Antes de que se use el cifrado (cookies, sesión): cada instalación usa su propia clave.
        InstallationKey::apply();

        $this->app->bind(SaveFileDialog::class, NativeSaveFileDialog::class);
    }

    public function boot(): void
    {
        // En desarrollo, avisar de errores comunes de Eloquent (lazy loading, atributos inexistentes).
        Model::shouldBeStrict(! $this->app->isProduction());

        Event::subscribe(HandleAppUpdates::class);
    }
}
