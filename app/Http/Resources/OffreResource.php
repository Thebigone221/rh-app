<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OffreResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'titre' => $this->titre,
            'description' => $this->description,
            'departement' => new DepartementResource($this->whenLoaded('departement')),
            'type_contrat' => $this->type_contrat,
            'experience_requise' => $this->experience_requise,
            'competences_requises' => $this->competences_requises,
            'salaire_propose' => $this->salaire_propose,
            'date_publication' => $this->date_publication,
            'date_limite' => $this->date_limite,
            'statut' => $this->statut,
            'candidats_count' => $this->whenCounted('candidats'),
            'candidats' => CandidatResource::collection($this->whenLoaded('candidats')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
