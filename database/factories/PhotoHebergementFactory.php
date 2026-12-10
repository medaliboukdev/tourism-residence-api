<?php

namespace Database\Factories;

use App\Models\Hebergement;
use App\Models\PhotoHebergement;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PhotoHebergement> */
class PhotoHebergementFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'hebergement_id' => Hebergement::factory(),
            'url' => 'https://example.test/photos/'.fake()->uuid().'.jpg',
        ];
    }
}
