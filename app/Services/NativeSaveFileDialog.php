<?php

namespace App\Services;

use App\Contracts\SaveFileDialog;
use Native\Desktop\Dialog;
use Native\Desktop\Facades\Shell;

class NativeSaveFileDialog implements SaveFileDialog
{
    public function ask(string $defaultName, string $filterName, array $extensions): ?string
    {
        $path = Dialog::new()
            ->title('Guardar como')
            ->defaultPath($defaultName)
            ->filter($filterName, $extensions)
            ->save();

        return is_string($path) && $path !== '' ? $path : null;
    }

    public function reveal(string $path): void
    {
        Shell::showInFolder($path);
    }
}
