<?php

namespace App\Support;

/**
 * Nombre de la zona horaria de Windows ("Argentina Standard Time").
 *
 * System::timezone() de NativePHP ejecuta "tzutil /g" sin ruta; dentro de la app
 * empaquetada el PATH del proceso PHP no siempre incluye System32 y entonces devuelve
 * "UTC" sin avisar. Acá se usa la ruta absoluta de tzutil.exe.
 */
class WindowsTimezone
{
    public function name(): ?string
    {
        if (PHP_OS_FAMILY !== 'Windows' || ! function_exists('exec')) {
            return null;
        }

        $systemRoot = getenv('SystemRoot') ?: getenv('windir') ?: 'C:\\Windows';
        $tzutil = $systemRoot.'\\System32\\tzutil.exe';

        if (! is_file($tzutil)) {
            return null;
        }

        $output = [];
        $code = 1;
        exec('"'.$tzutil.'" /g', $output, $code);

        $name = trim(implode('', $output));

        return $code === 0 && $name !== '' ? $name : null;
    }
}
