<?php

namespace Database\Factories;

use App\Models\Rencontre;
use App\Models\Round;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Rencontre>
 */
class RencontreFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'round_id' => Round::factory(),
            'numero_match' => fake()->unique()->numberBetween(1, 1000),
        ];
    }
}
