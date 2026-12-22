<?php

namespace Database\Factories;

use App\Models\Quote;
use App\Services\CostCalculator;
use App\Services\CostInput;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Por defecto crea la cotización del ejemplo del Excel (400 g, 16 h) con
 * resultados calculados de verdad, para que los importes sean coherentes.
 *
 * @extends Factory<Quote>
 */
class QuoteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'part_name' => fake()->randomElement(['Soporte', 'Maceta', 'Llavero', 'Engranaje', 'Caja']),
            'client' => fake()->optional()->name(),
            'notes' => null,
            'printer_name' => 'Artillery',
            'filament_name' => 'PLA genérico',
            ...self::computed(400, 960),
        ];
    }

    /** Cambia peso y tiempo y recalcula los importes. */
    public function piece(float|int $grams, int $minutes): static
    {
        return $this->state(fn () => self::computed($grams, $minutes));
    }

    /** @return array<string, string|int> */
    private static function computed(float|int $grams, int $minutes): array
    {
        $input = new CostInput($grams, $minutes, '0.35', '23000', '277', '40', '40', '100');

        return Quote::snapshot($input, (new CostCalculator)->calculate($input));
    }
}
