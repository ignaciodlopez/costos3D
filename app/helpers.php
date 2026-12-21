<?php

use App\Models\Setting;
use Carbon\CarbonInterface;

if (! function_exists('money')) {
    /** Formatea un importe con el símbolo y los decimales configurados (1.234,56). */
    function money(?float $value, ?int $decimals = null): string
    {
        if ($value === null) {
            return '—';
        }

        $decimals ??= (int) Setting::get('decimals');
        $symbol = (string) Setting::get('currency_symbol');

        return trim($symbol.' '.number_format($value, $decimals, ',', '.'));
    }
}

if (! function_exists('num')) {
    /** Formatea un número con separadores locales, sin ceros decimales sobrantes. */
    function num(?float $value, int $maxDecimals = 2): string
    {
        if ($value === null) {
            return '—';
        }

        $formatted = number_format($value, $maxDecimals, ',', '.');

        return $maxDecimals > 0 ? rtrim(rtrim($formatted, '0'), ',') : $formatted;
    }
}

if (! function_exists('local_datetime')) {
    /** Muestra una fecha guardada en UTC en la zona horaria configurada. */
    function local_datetime(?CarbonInterface $date, string $format = 'd/m/Y H:i'): string
    {
        if ($date === null) {
            return '—';
        }

        return $date->copy()->setTimezone(Setting::get('timezone') ?: 'UTC')->format($format);
    }
}

if (! function_exists('parse_number')) {
    /**
     * Convierte lo que escribe el usuario en un número.
     * Devuelve null si está vacío o no es numérico. Acepta coma decimal ("0,35").
     */
    function parse_number(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        $value = str_replace(',', '.', $value);

        return is_numeric($value) ? (float) $value : null;
    }
}
