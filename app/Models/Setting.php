<?php

namespace App\Models;

use App\Enums\SettingKey;
use App\Support\Decimal;
use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Model;

/**
 * Configuración clave/valor guardada en la base del usuario.
 *
 * @property string $key
 * @property string|null $value
 */
class Setting extends Model
{
    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['key', 'value'];

    /**
     * Caché por request: evita una consulta por cada importe formateado.
     *
     * @var array<string, string|null>|null
     */
    private static ?array $cache = null;

    public static function get(SettingKey $key): string
    {
        return self::allValues()[$key->value] ?? $key->default();
    }

    public static function set(SettingKey $key, string $value): void
    {
        static::query()->updateOrCreate(['key' => $key->value], ['value' => $value]);
        self::$cache = null;
    }

    /** @return array<string, string|null> */
    public static function allValues(): array
    {
        if (self::$cache === null) {
            $defaults = [];
            foreach (SettingKey::cases() as $case) {
                $defaults[$case->value] = $case->default();
            }

            /** @var array<string, string|null> $stored */
            $stored = static::query()->pluck('value', 'key')->all();
            self::$cache = array_merge($defaults, $stored);
        }

        return self::$cache;
    }

    public static function flushCache(): void
    {
        self::$cache = null;
    }

    // Lectores con tipo -----------------------------------------------------

    public static function decimal(SettingKey $key): BigDecimal
    {
        return Decimal::parse(self::get($key)) ?? Decimal::of($key->default());
    }

    public static function currencySymbol(): string
    {
        return self::get(SettingKey::CurrencySymbol);
    }

    public static function decimals(): int
    {
        return max(0, min(4, (int) self::get(SettingKey::Decimals)));
    }

    public static function timezone(): string
    {
        $timezone = self::get(SettingKey::Timezone);

        return in_array($timezone, \DateTimeZone::listIdentifiers(\DateTimeZone::ALL_WITH_BC), true)
            ? $timezone
            : 'UTC';
    }
}
