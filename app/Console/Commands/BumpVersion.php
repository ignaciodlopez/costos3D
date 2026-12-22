<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * Sube NATIVEPHP_APP_VERSION en el .env.
 *
 * La documentación de NativePHP pide subir la versión en cada build: las migraciones
 * solo se aplican en la PC del usuario cuando cambia la versión.
 */
class BumpVersion extends Command
{
    protected $signature = 'app:version
        {version=patch : patch, minor, major o una versión exacta (1.2.0)}
        {--dry-run : Mostrar la nueva versión sin guardarla}';

    protected $description = 'Sube la versión de la app (NATIVEPHP_APP_VERSION) en el .env';

    public function handle(): int
    {
        $envPath = $this->laravel->environmentFilePath();
        $contents = is_file($envPath) ? (string) file_get_contents($envPath) : '';

        $current = preg_match('/^NATIVEPHP_APP_VERSION=(.*)$/m', $contents, $m) ? trim($m[1], " \t\"'") : '1.0.0';

        $next = self::next($current, (string) $this->argument('version'));
        if ($next === null) {
            $this->error('Versión inválida. Usá patch, minor, major o un número como 1.2.0.');

            return self::FAILURE;
        }

        // Una versión exacta puede ser igual a la actual (la CI la fija desde el tag), nunca menor:
        // si baja, las migraciones nuevas no se aplicarían en las PCs de los usuarios.
        if (version_compare($next, $current, '<')) {
            $this->error("La nueva versión ({$next}) no puede ser menor que la actual ({$current}).");

            return self::FAILURE;
        }

        if (! $this->option('dry-run')) {
            $line = "NATIVEPHP_APP_VERSION={$next}";
            $contents = preg_match('/^NATIVEPHP_APP_VERSION=.*$/m', $contents)
                ? (string) preg_replace('/^NATIVEPHP_APP_VERSION=.*$/m', $line, $contents)
                : rtrim($contents)."\n{$line}\n";

            file_put_contents($envPath, $contents);
        }

        $this->info("Versión: {$current} → {$next}");

        return self::SUCCESS;
    }

    public static function next(string $current, string $bump): ?string
    {
        if (preg_match('/^\d+\.\d+\.\d+$/', $bump)) {
            return $bump;
        }

        if (! preg_match('/^(\d+)\.(\d+)\.(\d+)/', $current, $m)) {
            $m = [null, 1, 0, 0];
        }
        [$major, $minor, $patch] = [(int) $m[1], (int) $m[2], (int) $m[3]];

        return match ($bump) {
            'major' => ($major + 1).'.0.0',
            'minor' => "{$major}.".($minor + 1).'.0',
            'patch' => "{$major}.{$minor}.".($patch + 1),
            default => null,
        };
    }
}
