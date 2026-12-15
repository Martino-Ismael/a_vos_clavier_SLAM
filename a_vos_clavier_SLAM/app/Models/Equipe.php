<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['tournoi_id', 'nom', 'url_image', 'points_tournoi'])]
class Equipe extends Model
{
    use HasUuids;

    protected $table = 'equipes';
}
