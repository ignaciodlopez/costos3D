<?php

/*
 * Copia build-resources/installer.nsh a la carpeta "build" del proyecto Electron, que es donde
 * electron-builder busca el include personalizado del instalador NSIS.
 *
 * Se ejecuta desde "prebuild" en config/nativephp.php. Usa el mismo criterio que NativePHP para
 * ubicar el proyecto Electron: el publicado en nativephp/electron o, si no existe, el de vendor.
 */

$root = dirname(__DIR__);

$electron = file_exists($root.'/nativephp/electron/package.json')
    ? $root.'/nativephp/electron'
    : $root.'/vendor/nativephp/desktop/resources/electron';

$destination = $electron.'/build/installer.nsh';

if (! is_dir(dirname($destination))) {
    fwrite(STDERR, "No existe la carpeta de recursos de build: {$electron}/build\n");
    exit(1);
}

if (! copy(__DIR__.'/installer.nsh', $destination)) {
    fwrite(STDERR, "No se pudo copiar installer.nsh a {$destination}\n");
    exit(1);
}

echo "installer.nsh copiado a {$destination}\n";
