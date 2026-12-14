<?php

namespace App\Models;

use Database\Factories\JeuFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Jeu (cahier des charges) : identifiant unique (uuid), titre, url d'image.
 */
#[Fillable(['titre', 'url_image'])]
class Jeu extends Model
{
    /** @use HasFactory<JeuFactory> */
    use HasFactory, HasUuids;

    protected $table = 'jeux';

    /**
     * Les tournois qui se jouent sur ce jeu.
     *
     * @return HasMany<Tournoi, $this>
     */
    public function tournois(): HasMany
    {
        return $this->hasMany(Tournoi::class);
    }
}
