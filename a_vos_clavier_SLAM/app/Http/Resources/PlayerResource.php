<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PlayerResource extends JsonResource
{
    /**
     * Les informations d'un joueur : identifiant, tagname, avatar et équipe.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tagname' => $this->tagname,
            'url_avatar' => $this->url_avatar,
            'equipe_id' => $this->equipe_id,
        ];
    }
}
