<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class JeuResource extends JsonResource
{
    /**
     * Les informations d'un jeu (cahier des charges) : identifiant, titre, url d'image.
     *
     * @return array{id: string, titre: string, url_image: string}
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'titre' => $this->titre,
            'url_image' => $this->url_image,
        ];
    }
}
