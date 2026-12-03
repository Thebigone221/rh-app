<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\CareerPlan;
use App\Models\Employe;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TalentController extends Controller
{
    public function index(): JsonResponse
    {
        $talents = Employe::where('statut', 'actif')->with('departement')->get()->map(fn($e) => [
            'id' => $e->id,
            'nom' => $e->prenom . ' ' . $e->nom,
            'prenom' => $e->prenom,
            'full_name' => $e->full_name,
            'poste' => $e->poste,
            'departement' => $e->departement ? $e->departement->nom : '',
            'score_performance' => round($e->evaluations()->avg('score') ?? 0, 1),
            'potentiel' => 'Moyen',
            'statut' => 'actif',
        ]);
        return response()->json(['data' => $talents]);
    }

    public function careerPlans(Request $request): JsonResponse
    {
        $query = CareerPlan::with('employe', 'createur');

        if ($request->has('employe_id')) {
            $query->where('employe_id', $request->employe_id);
        }

        $plans = $query->latest()->paginate(min((int) $request->per_page, 100) ?: 15);

        return response()->json($plans);
    }

    public function storeCareerPlan(Request $request): JsonResponse
    {
        $data = $request->validate([
            'employe_id' => 'required|exists:employes,id',
            'poste_actuel' => 'required|string|max:255',
            'poste_cible' => 'required|string|max:255',
            'statut' => 'nullable|string|in:brouillon,en_cours,termine,abandonne',
            'date_debut' => 'required|date',
            'date_fin_prevue' => 'nullable|date|after_or_equal:date_debut',
            'objectifs' => 'nullable|array',
            'objectifs.*' => 'string|max:1000',
        ]);

        $data['cree_par'] = $request->user()->id;
        $plan = CareerPlan::create($data);

        return response()->json($plan->load('employe', 'createur'), 201);
    }

    public function showCareerPlan(CareerPlan $careerPlan): JsonResponse
    {
        return response()->json($careerPlan->load('employe', 'createur'));
    }

    public function updateCareerPlan(Request $request, CareerPlan $careerPlan): JsonResponse
    {
        $data = $request->validate([
            'poste_actuel' => 'sometimes|string|max:255',
            'poste_cible' => 'sometimes|string|max:255',
            'statut' => 'nullable|string|in:brouillon,en_cours,termine,abandonne',
            'date_debut' => 'sometimes|date',
            'date_fin_prevue' => 'nullable|date|after_or_equal:date_debut',
            'objectifs' => 'nullable|array',
            'objectifs.*' => 'string|max:1000',
        ]);

        $careerPlan->update($data);

        return response()->json($careerPlan->load('employe', 'createur'));
    }

    public function destroyCareerPlan(CareerPlan $careerPlan): JsonResponse
    {
        $careerPlan->delete();
        return response()->json(['message' => 'Plan de carrière supprimé.']);
    }
}
