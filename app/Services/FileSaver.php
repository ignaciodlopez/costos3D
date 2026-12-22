<?php

namespace App\Services;

use App\Contracts\SaveFileDialog;
use App\Support\NativeRuntime;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Guarda un archivo generado por la app.
 *
 * Dentro de la app de escritorio abre el diálogo nativo "Guardar como" de Windows
 * y muestra el archivo en el Explorador. En el navegador (desarrollo, tests) lo descarga.
 */
class FileSaver
{
    public function __construct(private readonly SaveFileDialog $dialog) {}

    /**
     * @param  array<int, string>  $extensions
     * @return StreamedResponse|string|null Respuesta de descarga, ruta guardada, o null si se canceló.
     */
    public function save(string $filename, string $contents, string $filterName, array $extensions): StreamedResponse|string|null
    {
        if (! NativeRuntime::isRunning()) {
            return response()->streamDownload(function () use ($contents) {
                echo $contents;
            }, $filename);
        }

        $path = $this->dialog->ask($filename, $filterName, $extensions);

        if ($path === null) {
            return null;
        }

        file_put_contents($path, $contents);
        $this->dialog->reveal($path);

        return $path;
    }
}
