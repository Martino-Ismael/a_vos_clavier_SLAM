<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TournoiResource extends JsonResource
{
    /**
     * Un tournoi (cahier des charges) : identifiant, nom, jeu, statut, dates
     * au format DD/MM/YYYY et, s'ils sont chargés, ses rounds.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nom' => $this->nom,
            'jeu_id' => $this->jeu_id,
            'actif' => $this->actif,
            'date_debut' => $this->date_debut?->format('d/m/Y'),
            'date_fin' => $this->date_fin?->format('d/m/Y'),
            'rounds' => RoundResource::collection($this->whenLoaded('rounds')),
        ];
    }
}
