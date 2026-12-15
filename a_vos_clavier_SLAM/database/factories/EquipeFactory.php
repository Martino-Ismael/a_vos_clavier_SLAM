<?php

namespace Database\Factories;

use App\Models\Equipe;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * @extends Factory<Equipe>
 */
class EquipeFactory extends Factory
{
    protected $model = Equipe::class;

    public function definition(): array
    {
        $nom = 'Equipe ' . $this->faker->unique()->word();

        return [
            'tournoi_id' => DB::table('tournois')->value('id'),
            'nom' => $nom,
            'url_image' => 'images/equipes/' . Str::slug($nom) . '.png',
            'points_tournoi' => 0,
        ];
    }
}
