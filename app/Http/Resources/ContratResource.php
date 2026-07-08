<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ContratResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'date_debut' => $this->date_debut,
            'date_fin' => $this->date_fin,
            'duree' => $this->duree,
            'salaire' => $this->salaire,
            'created_at' => $this->created_at,
        ];
    }
}
