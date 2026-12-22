<?php

use App\Models\Setting;
use App\Support\Decimal;
use Carbon\CarbonInterface;

if (! function_exists('money')) {
    /** Formatea un importe con el símbolo y los decimales configurados: "$ 1.234,56". */
    function money(mixed $value, ?int $decimals = null): string
    {
        if (Decimal::parse($value) === null) {
            return '—';
        }

        return trim(Setting::currencySymbol().' '.Decimal::format($value, $decimals ?? Setting::decimals()));
    }
}

if (! function_exists('num')) {
    /** Formatea un número con separadores locales, sin ceros decimales sobrantes: "0,35". */
    function num(mixed $value, int $maxDecimals = 2): string
    {
        return Decimal::format($value, $maxDecimals, trimZeros: true);
    }
}

if (! function_exists('local_datetime')) {
    /** Muestra una fecha guardada en UTC en la zona horaria configurada. */
    function local_datetime(?CarbonInterface $date, string $format = 'd/m/Y H:i'): string
    {
        return $date?->copy()->setTimezone(Setting::timezone())->format($format) ?? '—';
    }
}
