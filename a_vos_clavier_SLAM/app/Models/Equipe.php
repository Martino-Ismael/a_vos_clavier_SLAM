<?php

namespace App\Models;

use Database\Factories\EquipeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['tournoi_id', 'nom', 'url_image', 'points_tournoi'])]
class Equipe extends Model
{
    /** @use HasFactory<EquipeFactory> */
    use HasFactory, HasUuids;

    protected $table = 'equipes';
}
