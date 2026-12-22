<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Native\Desktop\Events\Contracts\DispatchableFromNative;

/**
 * Se dispara desde el menú Ayuda → Buscar actualizaciones.
 * Implementa DispatchableFromNative porque lo envía Electron (ver la documentación de seguridad).
 */
class CheckForUpdatesRequested implements DispatchableFromNative
{
    use Dispatchable;

    /**
     * Electron envía exactamente estas dos claves (ver triggerMenuItemEvent en el plugin).
     *
     * @param  array<string, mixed>  $item  Ítem del menú que se clickeó (id, label, checked).
     * @param  array<string, mixed>  $combo  Teclas modificadoras del clic.
     */
    public function __construct(public array $item = [], public array $combo = []) {}
}
