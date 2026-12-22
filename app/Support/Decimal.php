<?php

namespace App\Support;

use Brick\Math\BigDecimal;
use Brick\Math\BigNumber;
use Brick\Math\Exception\MathException;
use Brick\Math\RoundingMode;

/**
 * Único punto de entrada para convertir y formatear números de la app.
 *
 * Los cálculos usan BigDecimal (exacto) en lugar de float, para que
 * 0,1 + 0,2 sea 0,3 y los importes no arrastren errores de redondeo.
 */
final class Decimal
{
    /**
     * Interpreta lo que escribe el usuario: "0,35", "0.35", " 23000 ", 23000.
     * Devuelve null si está vacío o no es un número.
     */
    public static function parse(mixed $value): ?BigDecimal
    {
        if ($value instanceof BigNumber) {
            return $value->toBigDecimal();
        }

        if (is_int($value) || is_float($value)) {
            return BigDecimal::of((string) $value);
        }

        if (! is_string($value)) {
            return null;
        }

        $value = str_replace(' ', '', trim($value));

        // Los puntos son separadores de miles en "23.000,50", "1.234.567" y "23.000"
        // (formato argentino). "0.350" y "1.5" siguen siendo decimales.
        $thousandsOnly = (bool) preg_match('/^-?[1-9]\d{0,2}\.\d{3}$/', $value);
        if (str_contains($value, ',') || substr_count($value, '.') > 1 || $thousandsOnly) {
            $value = str_replace('.', '', $value);
        }
        $value = str_replace(',', '.', $value);

        if ($value === '' || ! is_numeric($value) || str_contains(strtolower($value), 'e')) {
            return null;
        }

        try {
            return BigDecimal::of($value);
        } catch (MathException) {
            return null;
        }
    }

    /**
     * Cómo se va a leer lo que escribió la persona, cuando no coincide con lo escrito:
     * "1.5" → "1,5"; "23.000" → "23000"; "1.234,5" → "1234,5".
     * Devuelve null si ya está en forma canónica, está vacío o no es un número.
     * Se muestra junto al campo para que una entrada ambigua nunca se reinterprete en silencio.
     */
    public static function interpretation(?string $raw): ?string
    {
        $raw = trim((string) $raw);
        $number = self::parse($raw);

        if ($raw === '' || $number === null) {
            return null;
        }

        $canonical = self::forInput($number, max(4, $number->getScale()));

        return $raw === $canonical ? null : $canonical;
    }

    /** Como parse(), pero lanza si el valor no es numérico. */
    public static function of(mixed $value): BigDecimal
    {
        return self::parse($value)
            ?? throw new \InvalidArgumentException('Valor numérico inválido: '.var_export($value, true));
    }

    /**
     * Valor para un campo editable: coma decimal, sin separador de miles y sin
     * ceros sobrantes ("23000", "0,35"), para que al volver a leerlo no haya ambigüedad.
     */
    public static function forInput(mixed $value, int $maxDecimals = 4): string
    {
        $number = self::parse($value);

        if ($number === null) {
            return '';
        }

        $plain = (string) $number->toScale($maxDecimals, RoundingMode::HalfUp);
        if (str_contains($plain, '.')) {
            $plain = rtrim(rtrim($plain, '0'), '.');
        }

        return str_replace('.', ',', $plain);
    }

    /**
     * Formatea con separadores locales: 1234567.891 → "1.234.567,89".
     * Con $trimZeros quita los ceros decimales sobrantes ("0,3500" → "0,35").
     */
    public static function format(mixed $value, int $decimals, bool $trimZeros = false): string
    {
        $number = self::parse($value);

        if ($number === null) {
            return '—';
        }

        $rounded = (string) $number->toScale($decimals, RoundingMode::HalfUp);
        $negative = str_starts_with($rounded, '-');
        [$integer, $fraction] = array_pad(explode('.', ltrim($rounded, '-'), 2), 2, '');

        $integer = strrev(implode('.', str_split(strrev($integer), 3)));

        if ($trimZeros) {
            $fraction = rtrim($fraction, '0');
        }

        $result = $fraction === '' ? $integer : $integer.','.$fraction;

        return ($negative && trim($result, '0.,') !== '' ? '-' : '').$result;
    }
}
