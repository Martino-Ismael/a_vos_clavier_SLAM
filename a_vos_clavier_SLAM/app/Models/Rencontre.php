<?php

namespace App\Models;

use Database\Factories\RencontreFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Match (cahier des charges) : identifiant unique lié au Round, numéro de
 * match, un Round et des Équipes, avec le score de chaque équipe.
 *
 * La classe ne peut pas s'appeler « Match » : c'est un mot réservé de PHP 8.
 * Elle utilise la table « matchs ».
 */
#[Fillable(['id', 'round_id', 'numero_match'])]
class Rencontre extends Model
{
    /** @use HasFactory<RencontreFactory> */
    use HasFactory, HasUuids;

    protected $table = 'matchs';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'numero_match' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Round, $this>
     */
    public function round(): BelongsTo
    {
        return $this->belongsTo(Round::class);
    }

    /**
     * Les équipes qui s'affrontent, avec leur score (table equipe_match).
     *
     * @return BelongsToMany<Equipe, $this>
     */
    public function equipes(): BelongsToMany
    {
        return $this->belongsToMany(Equipe::class, 'equipe_match', 'match_id', 'equipe_id')
            ->withPivot('score')
            ->withTimestamps();
    }
}
