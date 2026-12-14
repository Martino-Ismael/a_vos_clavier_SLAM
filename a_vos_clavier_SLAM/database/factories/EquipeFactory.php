<?php

namespace Database\Factories;

use App\Models\Equipe;
use App\Models\Tournoi;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Equipe>
 */
class EquipeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tournoi_id' => Tournoi::factory(),
            'nom' => fake()->unique()->company(),
            'url_image' => 'images/equipes/'.fake()->slug(2).'.png',
            'points_tournoi' => 0,
        ];
    }
}
