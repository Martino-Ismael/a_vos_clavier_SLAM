<?php

namespace Database\Factories;

use App\Models\Jeu;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Jeu>
 */
class JeuFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'titre' => fake()->unique()->words(2, true),
            'url_image' => 'images/jeux/'.fake()->slug(2).'.png',
        ];
    }
}
