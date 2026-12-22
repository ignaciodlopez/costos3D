<?php

namespace App\Actions;

use App\Models\Filament;
use App\Models\Printer;
use App\Models\Quote;
use App\Services\CostCalculator;
use App\Services\CostInput;

/**
 * Calcula y guarda una cotización con una copia de los parámetros usados.
 */
final class CreateQuote
{
    public function __construct(private readonly CostCalculator $calculator) {}

    public function handle(
        CostInput $input,
        string $partName,
        ?string $client = null,
        ?string $notes = null,
        ?Printer $printer = null,
        ?Filament $filament = null,
    ): Quote {
        $result = $this->calculator->calculate($input);

        return Quote::query()->create([
            'part_name' => trim($partName),
            'client' => self::nullIfBlank($client),
            'notes' => self::nullIfBlank($notes),
            'printer_id' => $printer?->id,
            'filament_id' => $filament?->id,
            // Los nombres se copian para que el historial siga legible si se borran.
            'printer_name' => $printer?->name,
            'filament_name' => $filament?->label(),
            ...Quote::snapshot($input, $result),
        ]);
    }

    private static function nullIfBlank(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
