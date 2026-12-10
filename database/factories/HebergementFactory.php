<?php

namespace Database\Factories;

use App\Models\Hebergement;
use App\Models\Residence;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Hebergement> */
class HebergementFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'residence_id' => Residence::factory(),
            'nom' => fake()->words(3, true),
            'type' => fake()->randomElement(['cottage', 'special']),
            'stock' => fake()->numberBetween(0, 25),
            'capacite_maximale' => fake()->numberBetween(1, 10),
        ];
    }
}
