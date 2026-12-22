<?php

namespace Tests\Fakes;

use App\Contracts\SaveFileDialog;

/**
 * Reemplaza el diálogo "Guardar como" de Windows en los tests.
 * NativePHP no trae un fake para Dialog, por eso la app lo usa detrás de una interfaz.
 */
class FakeSaveFileDialog implements SaveFileDialog
{
    /** Ruta que "elige" el usuario; null simula que canceló. */
    public ?string $answer = null;

    public ?string $askedFor = null;

    public ?string $revealed = null;

    public function ask(string $defaultName, string $filterName, array $extensions): ?string
    {
        $this->askedFor = $defaultName;

        return $this->answer;
    }

    public function reveal(string $path): void
    {
        $this->revealed = $path;
    }
}
