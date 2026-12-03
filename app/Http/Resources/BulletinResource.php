<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BulletinResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'employe' => $this->whenLoaded('employe', fn() => [
                'id' => $this->employe->id,
                'full_name' => $this->employe->full_name,
                'matricule' => $this->employe->matricule,
            ]),
            'mois' => $this->mois,
            'annee' => $this->annee,
            'salaire_base' => $this->salaire_base,
            'primes' => $this->primes,
            'deductions' => $this->deductions,
            'net_a_payer' => $this->net_a_payer,
            'statut' => $this->statut,
            'date_generation' => $this->date_generation,
            'created_at' => $this->created_at,
        ];
    }
}
