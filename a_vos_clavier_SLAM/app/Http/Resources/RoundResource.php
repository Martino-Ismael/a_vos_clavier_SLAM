<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RoundResource extends JsonResource
{
    /**
     * Un round (cahier des charges, « List rounds for a tournament ») :
     * ID, nom et liste des IDs des matchs qui le composent.
     *
     * Le round n'a pas de nom en base (seulement un numéro) : le nom est
     * construit à partir du numéro.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nom' => 'Round '.$this->numero_round,
            'numero_round' => $this->numero_round,
            'tournoi_id' => $this->tournoi_id,
            'matchs' => $this->whenLoaded('matchs', fn () => $this->matchs->pluck('id')),
        ];
    }
}
