<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CongeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'employe' => new EmployeResource($this->whenLoaded('employe')),
            'type' => $this->type,
            'date_debut' => $this->date_debut,
            'date_fin' => $this->date_fin,
            'duree' => $this->duree,
            'statut' => $this->statut,
            'motif' => $this->motif,
            'validateur' => new UserResource($this->whenLoaded('validateur')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
