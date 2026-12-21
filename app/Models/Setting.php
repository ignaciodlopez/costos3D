<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['key', 'value'];

    /** Valores por defecto si la fila no existe (los mismos del Excel). */
    public const DEFAULTS = [
        'kwh_price' => '277',
        'amortization_pct' => '40',
        'other_pct' => '40',
        'profit_pct' => '100',
        'currency_symbol' => '$',
        'decimals' => '0',
        'timezone' => 'America/Argentina/Buenos_Aires',
    ];

    /** Caché por request: evita una consulta por cada número formateado. */
    private static ?array $cache = null;

    public static function get(string $key): ?string
    {
        return static::allValues()[$key] ?? null;
    }

    public static function set(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        static::$cache = null;
    }

    /** @return array<string, string|null> */
    public static function allValues(): array
    {
        return static::$cache ??= array_merge(self::DEFAULTS, static::query()->pluck('value', 'key')->all());
    }

    public static function flushCache(): void
    {
        static::$cache = null;
    }
}
