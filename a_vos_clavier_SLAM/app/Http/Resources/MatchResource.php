<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MatchResource extends JsonResource
{
    /**
     * Un match (cahier des charges, « List matches for a tournament ») :
     * ID, IDs des équipes qui s'affrontent et leurs scores respectifs.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'numero_match' => $this->numero_match,
            'round_id' => $this->round_id,
            'equipes' => $this->whenLoaded('equipes', fn () => $this->equipes->map(fn ($equipe) => [
                'id' => $equipe->id,
                'score' => (int) $equipe->pivot->score,
            ])),
        ];
    }
}
