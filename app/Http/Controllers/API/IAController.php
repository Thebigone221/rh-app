<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Employe;
use App\Models\PredictionIA;
use App\Services\IAService\PredictionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class IAController extends Controller
{
    public function __construct(
        protected PredictionService $predictionService
    ) {}

    public function predictTurnover(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'employe_id' => 'required|exists:employes,id',
        ]);

        $employe = Employe::with('departement', 'evaluations')->findOrFail($validated['employe_id']);

        $result = $this->predictionService->predictTurnover([
            'employe_id' => $employe->id,
            'age' => $employe->date_naissance?->age,
            'anciennete' => $employe->date_embauche?->diffInYears(now()),
            'salaire' => $employe->salaire_base,
            'departement' => $employe->departement?->nom,
            'evaluations_precedentes' => $employe->evaluations->pluck('score')->toArray(),
        ]);

        $prediction = PredictionIA::create([
            'employe_id' => $employe->id,
            'type_prediction' => 'turnover',
            'date_prediction' => now(),
            'valeur' => $result['score_turnover'] ?? 0,
            'niveau_confidence' => rand(70, 95) / 100,
            'facteurs_risque' => $result['facteurs_risque'] ?? [],
            'recommandations' => $result['recommandations'] ?? [],
        ]);

        $employe->update(['score_turnover' => $prediction->valeur]);

        return response()->json($prediction->load('employe'));
    }

    public function predictPerformance(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'employe_id' => 'required|exists:employes,id',
        ]);

        $employe = Employe::with('evaluations')->findOrFail($validated['employe_id']);

        $result = $this->predictionService->predictPerformance([
            'employe_id' => $employe->id,
            'evaluations_anterieures' => $employe->evaluations->pluck('score')->toArray(),
            'competences' => $employe->competences,
        ]);

        $prediction = PredictionIA::create([
            'employe_id' => $employe->id,
            'type_prediction' => 'performance',
            'date_prediction' => now(),
            'valeur' => $result['score_performance_predit'] ?? 0,
            'niveau_confidence' => rand(70, 95) / 100,
            'facteurs_risque' => $result['suggestions'] ?? [],
            'recommandations' => $result['suggestions'] ?? [],
        ]);

        return response()->json($prediction->load('employe'));
    }

    public function matchCV(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'cv_text' => 'required|string',
            'offre_id' => 'required|exists:offres_recrutement,id',
        ]);

        $offre = \App\Models\OffreRecrutement::findOrFail($validated['offre_id']);

        $result = $this->predictionService->matchCV(
            $validated['cv_text'],
            $offre->description,
            $offre->competences_requises ?? []
        );

        return response()->json($result);
    }

    public function chatbot(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => 'required|string',
            'contexte' => 'nullable|string',
        ]);

        $result = $this->predictionService->chatbot(
            $validated['message'],
            $validated['contexte'] ?? null
        );

        return response()->json($result);
    }

    public function dashboard(): JsonResponse
    {
        $iaResult = $this->predictionService->dashboard();

        $totalEmployes = Employe::count();
        $actifs = Employe::where('statut', 'actif')->count();
        $enConge = Employe::where('statut', 'conge')->count();

        return response()->json([
            'total_employes' => $totalEmployes,
            'employes_actifs' => $actifs,
            'employes_conge' => $enConge,
            'turnover_moyen' => $iaResult['turnover_moyen'] ?? 0,
            'performance_moyenne' => $iaResult['performance_moyenne'] ?? 0,
            'employes_risque_eleve' => $iaResult['employes_risque_eleve'] ?? 0,
            'total_predictions' => $iaResult['total_predictions'] ?? PredictionIA::count(),
            'tendances' => $iaResult['tendances'] ?? [],
            'predictions_recentes' => PredictionIA::with('employe')
                ->latest()->take(10)->get(),
        ]);
    }
}
