<?php

namespace App\Listeners;

use App\Events\CheckForUpdatesRequested;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Native\Desktop\Events\AutoUpdater\Error;
use Native\Desktop\Events\AutoUpdater\UpdateDownloaded;
use Native\Desktop\Events\AutoUpdater\UpdateNotAvailable;
use Native\Desktop\Facades\AutoUpdater;
use Native\Desktop\Notification;

/**
 * Avisa al usuario sobre las actualizaciones automáticas.
 *
 * Electron ya busca actualizaciones al arrancar; esto agrega la búsqueda manual
 * desde el menú y notificaciones de Windows con el resultado.
 */
class HandleAppUpdates
{
    /** Marca que la búsqueda la pidió el usuario: solo entonces se avisa "no hay novedades". */
    private const MANUAL_CHECK = 'updates.manual-check';

    public function checkRequested(CheckForUpdatesRequested $event): void
    {
        Cache::put(self::MANUAL_CHECK, true, now()->addMinutes(5));

        // La documentación avisa que llamarlo dos veces descarga la actualización dos veces.
        AutoUpdater::checkForUpdates();
    }

    public function downloaded(UpdateDownloaded $event): void
    {
        Cache::forget(self::MANUAL_CHECK);

        Notification::new()->title('Actualización lista')
            ->message("La versión {$event->version} se instala al cerrar Costos3D.")
            ->show();
    }

    public function notAvailable(UpdateNotAvailable $event): void
    {
        if (Cache::pull(self::MANUAL_CHECK)) {
            Notification::new()->title('Costos3D está actualizado')
                ->message('Ya tenés la última versión ('.config('nativephp.version').').')
                ->show();
        }
    }

    public function failed(Error $event): void
    {
        Log::warning('Error del actualizador automático.', ['error' => $event->message]);

        if (Cache::pull(self::MANUAL_CHECK)) {
            Notification::new()->title('No se pudo buscar actualizaciones')
                ->message('Revisá la conexión a internet e intentá de nuevo.')
                ->show();
        }
    }

    /** @return array<class-string, string> */
    public function subscribe(Dispatcher $events): array
    {
        return [
            CheckForUpdatesRequested::class => 'checkRequested',
            UpdateDownloaded::class => 'downloaded',
            UpdateNotAvailable::class => 'notAvailable',
            Error::class => 'failed',
        ];
    }
}
