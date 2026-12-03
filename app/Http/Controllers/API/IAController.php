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

        $score = $result['score_turnover'] ?? null;

        if ($score !== null) {
            $prediction = PredictionIA::create([
                'employe_id' => $employe->id,
                'type_prediction' => 'turnover',
                'date_prediction' => now(),
                'valeur' => $score,
                'niveau_confidence' => $result['niveau_confidence'] ?? null,
                'facteurs_risque' => $result['facteurs_risque'] ?? [],
                'recommandations' => $result['recommandations'] ?? [],
            ]);
            $employe->update(['score_turnover' => $score]);
            return response()->json($prediction->load('employe'));
        }

        return response()->json([
            'message' => $result['message'] ?? 'Service IA indisponible.',
            'employe_id' => $employe->id,
        ], 503);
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

        $score = $result['score_performance_predit'] ?? null;

        if ($score !== null) {
            $prediction = PredictionIA::create([
                'employe_id' => $employe->id,
                'type_prediction' => 'performance',
                'date_prediction' => now(),
                'valeur' => $score,
                'niveau_confidence' => $result['niveau_confidence'] ?? null,
                'facteurs_risque' => $result['suggestions'] ?? [],
                'recommandations' => $result['suggestions'] ?? [],
            ]);
            return response()->json($prediction->load('employe'));
        }

        return response()->json([
            'message' => $result['message'] ?? 'Service IA indisponible.',
            'employe_id' => $employe->id,
        ], 503);
    }

    public function matchCV(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'cv_text' => 'nullable|string|max:10000',
            'cv' => 'nullable|file|mimes:pdf,doc,docx,txt|max:10240',
            'offre_id' => 'required|exists:offres_recrutement,id',
        ]);

        $offre = \App\Models\OffreRecrutement::findOrFail($validated['offre_id']);

        $cvText = $validated['cv_text'] ?? '';

        if (empty($cvText) && $request->hasFile('cv')) {
            $cvText = $this->extractTextFromFile($request->file('cv'));
        }

        if (empty($cvText)) {
            return response()->json([
                'message' => 'Impossible d\'extraire le texte du fichier. Veuillez fournir un fichier texte ou coller le contenu du CV.',
            ], 422);
        }

        $result = $this->predictionService->matchCV(
            $cvText,
            $offre->description,
            $offre->competences_requises ?? []
        );

        return response()->json($result);
    }

    private function extractTextFromFile($file): string
    {
        $extension = strtolower($file->getClientOriginalExtension());

        if ($extension === 'txt') {
        return '';
        }

        if ($extension === 'pdf') {
            try {
                $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadFile($file->getRealPath());
                return $pdf->text();
            } catch (\Exception $e) {
                return '[Document PDF: ' . $file->getClientOriginalName() . ']';
            }
        }

        if (in_array($extension, ['doc', 'docx'])) {
            return '[Document Word: ' . $file->getClientOriginalName() . ']';
        }

        return (string) file_get_contents($file->getRealPath());
    }

    public function chatbot(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => 'required|string|max:5000',
            'contexte' => 'nullable|string|max:2000',
        ]);

        $result = $this->predictionService->chatbot(
            $validated['message'],
            $validated['contexte'] ?? null
        );

        return response()->json($result);
    }

    public function voice(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'text' => 'required|string|max:5000',
        ]);
        return $this->chatbot($request->merge(['message' => $validated['text']]));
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
            'turnover_moyen' => $iaResult['turnover_moyen'],
            'performance_moyenne' => $iaResult['performance_moyenne'],
            'employes_risque_eleve' => $iaResult['employes_risque_eleve'],
            'total_predictions' => $iaResult['total_predictions'] ?? PredictionIA::count(),
            'tendances' => $iaResult['tendances'] ?? [],
            'predictions_recentes' => PredictionIA::with('employe')
                ->latest()->take(10)->get(),
        ]);
    }
}
