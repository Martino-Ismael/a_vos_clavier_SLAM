<?php

namespace Database\Factories;

use App\Models\Jeu;
use App\Models\Tournoi;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tournoi>
 */
class TournoiFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'jeu_id' => Jeu::factory(),
            'nom' => 'Tournoi '.fake()->words(2, true),
            'actif' => true,
            'date_debut' => '2027-04-07',
            'date_fin' => '2027-04-07',
        ];
    }
}
