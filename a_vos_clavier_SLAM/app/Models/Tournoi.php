<?php

namespace App\Models;

use Database\Factories\TournoiFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/**
 * Tournoi (cahier des charges) : identifiant unique (uuid), nom, statut
 * actif ou inactif, date de début, date de fin et un Jeu.
 */
#[Fillable(['jeu_id', 'nom', 'actif', 'date_debut', 'date_fin'])]
class Tournoi extends Model
{
    /** @use HasFactory<TournoiFactory> */
    use HasFactory, HasUuids;

    protected $table = 'tournois';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'actif' => 'boolean',
            'date_debut' => 'date',
            'date_fin' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Jeu, $this>
     */
    public function jeu(): BelongsTo
    {
        return $this->belongsTo(Jeu::class);
    }

    /**
     * @return HasMany<Equipe, $this>
     */
    public function equipes(): HasMany
    {
        return $this->hasMany(Equipe::class);
    }

    /**
     * Les rounds du tournoi, dans l'ordre de leur numéro.
     *
     * @return HasMany<Round, $this>
     */
    public function rounds(): HasMany
    {
        return $this->hasMany(Round::class)->orderBy('numero_round');
    }

    /**
     * Tous les matchs du tournoi, en passant par ses rounds.
     *
     * @return HasManyThrough<Rencontre, Round, $this>
     */
    public function matchs(): HasManyThrough
    {
        return $this->hasManyThrough(Rencontre::class, Round::class);
    }
}
