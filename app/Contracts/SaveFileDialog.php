<?php

namespace App\Contracts;

/**
 * Diálogo "Guardar como" del sistema operativo.
 * Está detrás de una interfaz para poder reemplazarlo en los tests.
 */
interface SaveFileDialog
{
    /**
     * Pregunta dónde guardar. Devuelve la ruta elegida o null si se canceló.
     *
     * @param  array<int, string>  $extensions
     */
    public function ask(string $defaultName, string $filterName, array $extensions): ?string;

    /** Muestra el archivo en el Explorador de Windows. */
    public function reveal(string $path): void;
}
