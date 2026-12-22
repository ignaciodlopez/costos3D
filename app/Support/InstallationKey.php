<?php

namespace App\Support;

use Illuminate\Encryption\Encrypter;

/**
 * Clave de cifrado propia de cada instalación.
 *
 * La guía de seguridad de NativePHP advierte que el .env empaquetado lo puede leer
 * cualquiera, así que el APP_KEY no se incluye en el instalador (ver cleanup_env_keys).
 * En su lugar, cada PC genera la suya en el primer arranque y la guarda en su carpeta
 * de datos (%APPDATA%\costos3d\storage\app\installation.key).
 */
final class InstallationKey
{
    public static function apply(): void
    {
        $storage = NativeRuntime::storagePath();

        // Fuera de la app de escritorio se usa el APP_KEY del .env, como siempre.
        if ($storage === null) {
            return;
        }

        config(['app.key' => self::loadOrCreate($storage.DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'installation.key')]);
    }

    public static function loadOrCreate(string $path): string
    {
        $existing = is_file($path) ? trim((string) file_get_contents($path)) : '';

        if (self::isValid($existing)) {
            return $existing;
        }

        $key = 'base64:'.base64_encode(Encrypter::generateKey(config('app.cipher', 'AES-256-CBC')));

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0700, true);
        }
        file_put_contents($path, $key, LOCK_EX);

        return $key;
    }

    private static function isValid(string $key): bool
    {
        if (! str_starts_with($key, 'base64:')) {
            return false;
        }

        $raw = base64_decode(substr($key, 7), true);

        return $raw !== false && Encrypter::supported($raw, config('app.cipher', 'AES-256-CBC'));
    }
}
