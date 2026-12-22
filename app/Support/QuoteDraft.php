<?php

namespace App\Support;

use App\Models\Quote;

/**
 * Borrador de la cotización en curso, guardado en la sesión mientras la app está abierta.
 * Así, salir a Impresoras o Configuración y volver no pierde lo que se había cargado.
 */
final class QuoteDraft
{
    private const KEY = 'calculator.draft';

    /**
     * Borrador para recotizar: la pieza de una cotización guardada, con los precios de hoy.
     * Las tarifas y los porcentajes no se copian: quedan los de Configuración. Solo se copian
     * la potencia y el precio del filamento cuando la original no usaba un perfil.
     *
     * @return array<string, mixed>
     */
    public static function fromQuote(Quote $quote): array
    {
        $draft = [
            'fromQuoteId' => $quote->id,
            'printerId' => $quote->printer_id,
            'filamentId' => $quote->filament_id,
            'partName' => $quote->part_name,
            'client' => (string) $quote->client,
            'notes' => (string) $quote->notes,
            'weightGrams' => Decimal::forInput($quote->weight_grams),
            'hours' => (string) intdiv($quote->minutes, 60),
            'mins' => (string) ($quote->minutes % 60),
        ];

        if (! $quote->printer_id || ! $quote->printer) {
            $draft['powerKw'] = Decimal::forInput($quote->power_kw, 4);
        }
        if (! $quote->filament_id || ! $quote->filament) {
            $draft['pricePerKg'] = Decimal::forInput($quote->price_per_kg);
        }

        return $draft;
    }

    /** @return array<string, mixed>|null */
    public static function get(): ?array
    {
        $draft = session(self::KEY);

        return is_array($draft) ? $draft : null;
    }

    /** @param array<string, mixed> $draft */
    public static function put(array $draft): void
    {
        session([self::KEY => $draft]);
    }

    public static function forget(): void
    {
        session()->forget(self::KEY);
    }

    public static function exists(): bool
    {
        return self::get() !== null;
    }
}
