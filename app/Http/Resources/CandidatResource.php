<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CandidatResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'offre' => new OffreResource($this->whenLoaded('offre')),
            'nom' => $this->nom,
            'prenom' => $this->prenom,
            'full_name' => $this->full_name,
            'email' => $this->email,
            'telephone' => $this->telephone,
            'cv_url' => $this->cv_path ? asset('storage/' . $this->cv_path) : null,
            'lettre_url' => $this->lettre_path ? asset('storage/' . $this->lettre_path) : null,
            'statut' => $this->statut,
            'score_matching' => $this->score_matching,
            'analyse_ia' => $this->analyse_ia,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
