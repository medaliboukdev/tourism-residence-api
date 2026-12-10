<?php

namespace Database\Factories;

use App\Models\Residence;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Residence> */
class ResidenceFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'nom' => 'Résidence '.fake()->city(),
            'destination' => fake()->city(),
            'description' => fake()->paragraph(),
            'indice_popularite' => fake()->numberBetween(0, 100),
            'prix' => sprintf('%d.%02d', fake()->numberBetween(60, 350), fake()->numberBetween(0, 99)),
            'prix_promo' => null,
        ];
    }
}
