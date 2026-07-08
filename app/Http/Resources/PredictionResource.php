<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PredictionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'employe' => new EmployeResource($this->whenLoaded('employe')),
            'type_prediction' => $this->type_prediction,
            'date_prediction' => $this->date_prediction,
            'valeur' => $this->valeur,
            'niveau_confidence' => $this->niveau_confidence,
            'facteurs_risque' => $this->facteurs_risque,
            'recommandations' => $this->recommandations,
            'date_validation' => $this->date_validation,
            'created_at' => $this->created_at,
        ];
    }
}
