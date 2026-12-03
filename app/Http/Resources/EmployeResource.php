<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmployeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'matricule' => $this->matricule,
            'nom' => $this->nom,
            'prenom' => $this->prenom,
            'full_name' => $this->full_name,
            'email' => $this->email,
            'telephone' => $this->telephone,
            'date_naissance' => $this->date_naissance,
            'lieu_naissance' => $this->lieu_naissance,
            'sexe' => $this->sexe,
            'nationalite' => $this->nationalite,
            'adresse' => $this->adresse,
            'ville' => $this->ville,
            'pays' => $this->pays,
            'date_embauche' => $this->date_embauche,
            'statut' => $this->statut,
            'poste' => $this->poste,
            'departement' => new DepartementResource($this->whenLoaded('departement')),
            'user' => $this->whenLoaded('user', fn() => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'avatar_url' => $this->user->avatar_url,
            ]),
            'manager' => $this->whenLoaded('manager', fn() => $this->manager ? [
                'id' => $this->manager->id,
                'name' => $this->manager->name,
                'avatar_url' => $this->manager->avatar_url,
            ] : null),
            'salaire_base' => $this->salaire_base,
            'type_contrat' => $this->type_contrat,
            'competences' => $this->competences,
            'certifications' => $this->certifications,
            'langues' => $this->langues,
            'score_performance' => $this->score_performance,
            'score_turnover' => $this->score_turnover,
            'derniere_evaluation' => $this->derniere_evaluation,
            'contrats' => ContratResource::collection($this->whenLoaded('contrats')),
            'evaluations' => EvaluationResource::collection($this->whenLoaded('evaluations')),
            'conges' => CongeResource::collection($this->whenLoaded('conges')),
            'predictions' => PredictionResource::collection($this->whenLoaded('predictions')),
            'bulletins' => BulletinResource::collection($this->whenLoaded('bulletins')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'links' => [
                'self' => url("/api/employes/{$this->id}"),
                'evaluations' => url("/api/employes/{$this->id}/evaluations"),
                'conges' => url("/api/employes/{$this->id}/conges"),
            ],
        ];
    }
}
