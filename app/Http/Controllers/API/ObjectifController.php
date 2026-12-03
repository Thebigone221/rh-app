<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\KeyResult;
use App\Models\Objectif;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ObjectifController extends Controller
{
    public function index()
    {
        $user = request()->user();
        $query = Objectif::with('employe', 'keyResults');

        if ($user->hasRole('Manager')) {
            $query->whereHas('employe', fn($q) => $q->where('manager_id', $user->id));
        }
        if ($user->hasRole('Employe')) {
            $emp = $user->employe;
            $query->where('employe_id', $emp?->id);
        }

        return JsonResource::collection(
            $query->orderBy('created_at', 'desc')->paginate(15)
        );
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'employe_id' => 'required|exists:employes,id',
            'titre' => 'required|string|max:255',
            'description' => 'nullable|string|max:5000',
            'categorie' => 'nullable|in:performance,formation,personnel',
            'date_debut' => 'required|date',
            'date_fin' => 'nullable|date|after_or_equal:date_debut',
            'statut' => 'nullable|in:en_cours,atteint,partiellement,non_atteint',
            'key_results' => 'nullable|array',
            'key_results.*.titre' => 'required|string|max:255',
            'key_results.*.valeur_cible' => 'required|numeric|min:0',
            'key_results.*.valeur_actuelle' => 'nullable|numeric|min:0',
            'key_results.*.unite' => 'nullable|string|max:50',
            'key_results.*.poids' => 'nullable|integer|min:1',
        ]);

        $validated['cree_par'] = $request->user()->id;
        $objectif = Objectif::create($validated);

        if (!empty($validated['key_results'])) {
            foreach ($validated['key_results'] as $kr) {
                $objectif->keyResults()->create($kr);
            }
            $objectif->recalculerProgression();
        }

        return response()->json(
            new JsonResource($objectif->load('employe', 'keyResults')),
            201
        );
    }

    public function show(Objectif $objectif): JsonResource
    {
        return new JsonResource($objectif->load('employe', 'createur', 'keyResults'));
    }

    public function update(Request $request, Objectif $objectif): JsonResource
    {
        $validated = $request->validate([
            'titre' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:5000',
            'categorie' => 'nullable|in:performance,formation,personnel',
            'date_debut' => 'nullable|date',
            'date_fin' => 'nullable|date|after_or_equal:date_debut',
            'statut' => 'nullable|in:en_cours,atteint,partiellement,non_atteint',
        ]);

        $objectif->update($validated);
        return new JsonResource($objectif->load('employe', 'keyResults'));
    }

    public function destroy(Objectif $objectif): JsonResponse
    {
        $objectif->delete();
        return response()->json(['message' => 'Objectif supprimé.']);
    }

    public function updateKeyResult(Request $request, KeyResult $keyResult): JsonResource
    {
        $validated = $request->validate([
            'valeur_actuelle' => 'required|numeric|min:0',
        ]);

        $keyResult->update($validated);
        $keyResult->objectif->recalculerProgression();

        return new JsonResource($keyResult->load('objectif.employe'));
    }
}
