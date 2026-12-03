<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Employe;
use App\Models\Formation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;

class FormationController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Formation::with('employes');

        $user = $request->user();
        if ($user->hasRole('Employe')) {
            $employe = Employe::where('user_id', $user->id)->first();
            if ($employe) {
                $query->whereHas('employes', fn($q) => $q->where('employe_id', $employe->id));
            }
        } elseif ($user->hasRole('Manager')) {
            $employeIds = Employe::where('manager_id', $user->id)->pluck('id');
            $query->whereHas('employes', fn($q) => $q->whereIn('employe_id', $employeIds));
        }

        $formations = $query->orderBy('date_debut', 'desc')->paginate(15);

        return JsonResource::collection($formations);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'titre' => 'required|string|max:255',
            'description' => 'nullable|string|max:5000',
            'formateur' => 'nullable|string|max:255',
            'type' => 'nullable|in:interne,externe,en_ligne',
            'date_debut' => 'required|date',
            'date_fin' => 'nullable|date|after_or_equal:date_debut',
            'duree_heures' => 'nullable|integer|min:1',
            'statut' => 'nullable|in:planifiee,en_cours,terminee,annulee',
            'cout' => 'nullable|numeric|min:0',
            'lieu' => 'nullable|string|max:255',
            'employes' => 'nullable|array',
            'employes.*' => 'exists:employes,id',
        ]);

        $formation = Formation::create($validated);

        if (!empty($validated['employes'])) {
            $formation->employes()->syncWithPivotValues(
                $validated['employes'],
                ['date_inscription' => now()]
            );
        }

        return response()->json(
            new JsonResource($formation->load('employes')),
            201
        );
    }

    public function show(Formation $formation): JsonResource
    {
        return new JsonResource($formation->load('employes'));
    }

    public function update(Request $request, Formation $formation): JsonResource
    {
        $validated = $request->validate([
            'titre' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:5000',
            'formateur' => 'nullable|string|max:255',
            'type' => 'nullable|in:interne,externe,en_ligne',
            'date_debut' => 'nullable|date',
            'date_fin' => 'nullable|date|after_or_equal:date_debut',
            'duree_heures' => 'nullable|integer|min:1',
            'statut' => 'nullable|in:planifiee,en_cours,terminee,annulee',
            'cout' => 'nullable|numeric|min:0',
            'lieu' => 'nullable|string|max:255',
            'employes' => 'nullable|array',
            'employes.*' => 'exists:employes,id',
        ]);

        $formation->update($validated);

        if ($request->has('employes')) {
            $formation->employes()->syncWithPivotValues(
                $validated['employes'],
                ['date_inscription' => now()]
            );
        }

        return new JsonResource($formation->load('employes'));
    }

    public function destroy(Formation $formation): JsonResponse
    {
        $formation->delete();
        return response()->json(['message' => 'Formation supprimée.']);
    }
}
