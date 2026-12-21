<?php

namespace App\Services;

use Native\Desktop\Dialog;
use Native\Desktop\Facades\Shell;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Guarda un archivo generado por la app.
 *
 * Dentro de la app de escritorio abre el diálogo nativo "Guardar como" de Windows
 * y muestra el archivo en el Explorador. En el navegador (desarrollo, tests) lo descarga.
 */
class FileSaver
{
    /**
     * @param  array<string>  $extensions
     * @return StreamedResponse|string|null Respuesta de descarga, ruta guardada, o null si se canceló.
     */
    public function save(string $filename, string $contents, string $filterName, array $extensions): StreamedResponse|string|null
    {
        if (! config('nativephp-internal.running')) {
            return response()->streamDownload(fn () => print ($contents), $filename);
        }

        $path = Dialog::new()
            ->title('Guardar como')
            ->defaultPath($filename)
            ->filter($filterName, $extensions)
            ->save();

        if (! $path) {
            return null;
        }

        file_put_contents($path, $contents);
        Shell::showInFolder($path);

        return $path;
    }
}
