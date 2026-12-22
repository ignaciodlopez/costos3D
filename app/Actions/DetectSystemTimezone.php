<?php

namespace App\Actions;

use App\Enums\SettingKey;
use App\Models\Setting;
use App\Support\WindowsTimezone;
use Illuminate\Support\Facades\Log;
use Native\Desktop\Facades\System;
use Native\Desktop\Support\Timezones;
use Throwable;

/**
 * En el primer arranque toma la zona horaria de Windows.
 * Después no la vuelve a tocar: si el usuario la cambia en Configuración, se respeta.
 * Si no se puede determinar, deja la actual y lo reintenta en el próximo arranque.
 */
final class DetectSystemTimezone
{
    public function __construct(private readonly WindowsTimezone $windows) {}

    public function __invoke(): void
    {
        if (Setting::get(SettingKey::TimezoneLocked) === '1') {
            return;
        }

        $timezone = $this->detect();

        if ($timezone === null) {
            Log::info('No se pudo determinar la zona horaria del sistema; se reintenta en el próximo arranque.');

            return;
        }

        Setting::set(SettingKey::Timezone, $timezone);
        Setting::set(SettingKey::TimezoneLocked, '1');
    }

    private function detect(): ?string
    {
        try {
            $timezone = System::timezone();
        } catch (Throwable $e) {
            Log::warning('System::timezone() falló.', ['error' => $e->getMessage()]);
            $timezone = 'UTC';
        }

        // NativePHP devuelve "UTC" solo cuando no pudo leer la zona (el UTC real de Windows
        // se traduce a "Etc/UTC"): se reintenta con la ruta absoluta de tzutil.
        if ($timezone === 'UTC') {
            $name = $this->windows->name();
            $timezone = $name === null ? null : (new Timezones)->translateFromWindowsString($name);
        }

        if ($timezone === 'UTC') {
            return null;
        }

        // La documentación aclara que puede ser una aproximación: solo se acepta si PHP la reconoce.
        return $timezone !== null && in_array($timezone, \DateTimeZone::listIdentifiers(\DateTimeZone::ALL_WITH_BC), true)
            ? $timezone
            : null;
    }
}
