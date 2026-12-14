<?php

namespace App\Models;

use Database\Factories\EquipeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Équipe (cahier des charges) : identifiant unique (uuid), nom, url d'image
 * et points remportés lors du tournoi (différents du score d'un match).
 * Une équipe n'existe pas en dehors d'un tournoi.
 *
 * inscription : non_inscrite, en_attente (demandée par un membre),
 * validee ou refusee (décision d'un administrateur).
 */
#[Fillable(['tournoi_id', 'nom', 'url_image', 'points_tournoi', 'inscription'])]
class Equipe extends Model
{
    /** @use HasFactory<EquipeFactory> */
    use HasFactory, HasUuids;

    protected $table = 'equipes';

    /**
     * @return BelongsTo<Tournoi, $this>
     */
    public function tournoi(): BelongsTo
    {
        return $this->belongsTo(Tournoi::class);
    }

    /**
     * Les matchs joués par l'équipe, avec son score dans chacun (table equipe_match).
     *
     * @return BelongsToMany<Rencontre, $this>
     */
    public function matchs(): BelongsToMany
    {
        return $this->belongsToMany(Rencontre::class, 'equipe_match', 'equipe_id', 'match_id')
            ->withPivot('score')
            ->withTimestamps();
    }

    /**
     * Les joueurs de l'équipe.
     *
     * @return HasMany<Joueur, $this>
     */
    public function joueurs(): HasMany
    {
        return $this->hasMany(Joueur::class);
    }
}
