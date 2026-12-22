<?php

namespace App\Support;

/**
 * Único lugar que consulta si la app corre dentro de NativePHP (Electron).
 * Afuera (navegador, tests) las funciones nativas no están disponibles.
 */
final class NativeRuntime
{
    public static function isRunning(): bool
    {
        return (bool) config('nativephp-internal.running');
    }

    /** Carpeta de datos de la app (%APPDATA%\costos3d\storage), o null fuera de NativePHP. */
    public static function storagePath(): ?string
    {
        $path = config('nativephp-internal.storage_path');

        return is_string($path) && $path !== '' ? $path : null;
    }
}
