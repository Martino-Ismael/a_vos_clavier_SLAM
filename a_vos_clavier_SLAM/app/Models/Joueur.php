<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['tagname', 'url_avatar', 'equipe_id'])]
class Joueur extends Model
{
    use HasUuids;

    protected $table = 'joueurs';
}
