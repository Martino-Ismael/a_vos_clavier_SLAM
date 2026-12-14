<?php

namespace App\Models;

use Database\Factories\RoundFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Round (cahier des charges) : identifiant unique lié au Tournoi, numéro de
 * round et un Tournoi. Un round est composé de matchs.
 */
#[Fillable(['id', 'tournoi_id', 'numero_round'])]
class Round extends Model
{
    /** @use HasFactory<RoundFactory> */
    use HasFactory, HasUuids;

    protected $table = 'rounds';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'numero_round' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Tournoi, $this>
     */
    public function tournoi(): BelongsTo
    {
        return $this->belongsTo(Tournoi::class);
    }

    /**
     * Les matchs du round, dans l'ordre de leur numéro.
     *
     * @return HasMany<Rencontre, $this>
     */
    public function matchs(): HasMany
    {
        return $this->hasMany(Rencontre::class)->orderBy('numero_match');
    }
}
