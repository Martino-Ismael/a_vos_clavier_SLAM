<?php

namespace Database\Factories;

use App\Models\Round;
use App\Models\Tournoi;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Round>
 */
class RoundFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tournoi_id' => Tournoi::factory(),
            'numero_round' => fake()->unique()->numberBetween(1, 1000),
        ];
    }
}
