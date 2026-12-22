<?php

namespace Database\Factories;

use App\Models\Printer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Printer>
 */
class PrinterFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['Ender 3', 'Prusa MK4', 'Bambu P1S', 'Artillery Sidewinder']).' '.fake()->unique()->numberBetween(1, 999),
            'power_kw' => fake()->randomFloat(2, 0.1, 0.5),
            'active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['active' => false]);
    }
}
