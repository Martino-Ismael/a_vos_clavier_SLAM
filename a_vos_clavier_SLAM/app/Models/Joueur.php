<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Joueur : tagname, avatar, son équipe et, s'il s'est inscrit lui-même,
 * son compte (user_id). Un compte n'a qu'un joueur, donc qu'une équipe.
 */
#[Fillable(['tagname', 'url_avatar', 'equipe_id', 'user_id'])]
class Joueur extends Model
{
    use HasUuids;

    protected $table = 'joueurs';

    /**
     * @return BelongsTo<Equipe, $this>
     */
    public function equipe(): BelongsTo
    {
        return $this->belongsTo(Equipe::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
