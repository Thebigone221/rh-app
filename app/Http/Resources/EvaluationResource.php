<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EvaluationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'employe' => new EmployeResource($this->whenLoaded('employe')),
            'date' => $this->date,
            'objectifs' => $this->objectifs,
            'commentaires' => $this->commentaires,
            'score' => $this->score,
            'evaluateur' => new UserResource($this->whenLoaded('evaluateur')),
            'created_at' => $this->created_at,
        ];
    }
}
