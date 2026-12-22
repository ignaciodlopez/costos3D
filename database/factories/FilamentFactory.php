<?php

namespace Database\Factories;

use App\Models\Filament;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Filament>
 */
class FilamentFactory extends Factory
{
    public function definition(): array
    {
        $type = fake()->randomElement(['PLA', 'PETG', 'ABS', 'TPU']);

        return [
            'name' => $type.' '.fake()->colorName(),
            'type' => $type,
            'brand' => fake()->optional()->randomElement(['Grilon3', 'Printalot', 'eSun', 'Bambu']),
            'price_per_kg' => fake()->numberBetween(15, 40) * 1000,
            'active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['active' => false]);
    }
}
