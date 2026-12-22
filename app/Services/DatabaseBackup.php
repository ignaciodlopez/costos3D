<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * Copia de seguridad de los datos del usuario (configuración, impresoras,
 * filamentos y cotizaciones) en un archivo SQLite.
 *
 * La documentación de NativePHP advierte que la base del usuario puede corromperse;
 * esto le da una forma de guardar y recuperar su historial.
 */
class DatabaseBackup
{
    /** En orden de dependencias: primero las tablas a las que otras hacen referencia. */
    public const TABLES = ['settings', 'printers', 'filaments', 'quotes'];

    /** Crea una copia consistente de la base (aunque esté en uso) y devuelve su contenido. */
    public function export(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'costos3d-backup-');
        @unlink($path); // VACUUM INTO exige que el archivo no exista.

        try {
            DB::statement('VACUUM INTO ?', [$path]);

            return (string) file_get_contents($path);
        } finally {
            @unlink($path);
        }
    }

    /**
     * Reemplaza los datos actuales por los de una copia.
     * Solo copia las columnas que existen en ambas bases, así que acepta copias de versiones anteriores.
     *
     * @return array<string, int> Filas restauradas por tabla.
     *
     * @throws RuntimeException si el archivo no es una copia válida.
     */
    public function restore(string $file): array
    {
        $this->assertIsSqlite($file);

        DB::statement('ATTACH DATABASE ? AS backup', [$file]);

        try {
            $this->assertHasTables();

            $counts = DB::transaction(function () {
                foreach (array_reverse(self::TABLES) as $table) {
                    DB::table($table)->delete();
                }

                $counts = [];
                foreach (self::TABLES as $table) {
                    $columns = $this->sharedColumns($table);
                    $list = implode(', ', array_map(fn ($c) => '"'.$c.'"', $columns));

                    DB::statement("INSERT INTO main.\"{$table}\" ({$list}) SELECT {$list} FROM backup.\"{$table}\"");
                    $counts[$table] = DB::table($table)->count();
                }

                return $counts;
            });
        } finally {
            try {
                DB::statement('DETACH DATABASE backup');
            } catch (Throwable) {
                // Si ATTACH falló a mitad de camino no hay nada que soltar.
            }
        }

        Setting::flushCache();

        return $counts;
    }

    private function assertIsSqlite(string $file): void
    {
        $handle = @fopen($file, 'rb');
        $header = $handle ? fread($handle, 16) : false;
        if ($handle) {
            fclose($handle);
        }

        if ($header !== "SQLite format 3\0") {
            throw new RuntimeException('El archivo no es una copia de seguridad de Costos3D.');
        }
    }

    private function assertHasTables(): void
    {
        $found = collect(DB::select("SELECT name FROM backup.sqlite_master WHERE type = 'table'"))->pluck('name');

        $missing = array_diff(self::TABLES, $found->all());
        if ($missing !== []) {
            throw new RuntimeException('El archivo no es una copia de seguridad de Costos3D (faltan: '.implode(', ', $missing).').');
        }
    }

    /** @return array<int, string> */
    private function sharedColumns(string $table): array
    {
        $columns = fn (string $schema) => collect(DB::select("PRAGMA {$schema}.table_info(\"{$table}\")"))->pluck('name')->all();

        return array_values(array_intersect($columns('main'), $columns('backup')));
    }
}
