<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\PulseSurvey;
use App\Models\PulseResponse;
use App\Models\Employe;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PulseSurveyController extends Controller
{
    public function index(): JsonResponse
    {
        $surveys = PulseSurvey::withCount('responses')->latest()->get();
        return response()->json(['data' => $surveys]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'titre' => 'required|string|max:255',
            'questions' => 'required|array',
            'questions.*.libelle' => 'required|string|max:1000',
            'questions.*.type' => 'required|in:note,choix,texte',
        ]);

        $data['created_by'] = $request->user()->id;

        return response()->json(PulseSurvey::create($data), 201);
    }

    public function show(PulseSurvey $pulseSurvey): JsonResponse
    {
        return response()->json($pulseSurvey->loadCount('responses'));
    }

    public function update(Request $request, PulseSurvey $pulseSurvey): JsonResponse
    {
        $data = $request->validate([
            'titre' => 'sometimes|string|max:255',
            'questions' => 'sometimes|array',
            'actif' => 'sometimes|boolean',
        ]);

        $pulseSurvey->update($data);

        return response()->json($pulseSurvey);
    }

    public function destroy(PulseSurvey $pulseSurvey): JsonResponse
    {
        $pulseSurvey->responses()->delete();
        $pulseSurvey->delete();
        return response()->json(['message' => 'Supprimé']);
    }

    public function respond(Request $request, PulseSurvey $pulseSurvey): JsonResponse
    {
        $data = $request->validate([
            'reponses' => 'required|array',
        ]);

        $employe = Employe::where('user_id', $request->user()->id)->first();
        if (!$employe) {
            return response()->json(['message' => 'Employé non trouvé'], 404);
        }

        $response = PulseResponse::updateOrCreate(
            ['pulse_survey_id' => $pulseSurvey->id, 'employe_id' => $employe->id],
            ['reponses' => $data['reponses'], 'submitted_at' => now()]
        );

        return response()->json($response, 201);
    }

    public function results(PulseSurvey $pulseSurvey): JsonResponse
    {
        $responses = $pulseSurvey->responses()->with('employe')->get();
        $total = $responses->count();
        $questions = $pulseSurvey->questions;

        $aggregated = collect($questions)->map(function ($q, $i) use ($responses) {
            $notes = $responses->pluck("reponses.$i")->filter(fn($v) => is_numeric($v));
            return [
                'libelle' => $q['libelle'],
                'moyenne' => $notes->count() ? round($notes->avg(), 2) : null,
                'total_reponses' => $responses->count(),
            ];
        });

        return response()->json([
            'survey' => $pulseSurvey,
            'total_reponses' => $total,
            'taux_participation' => $total > 0 ? round(($total / Employe::count()) * 100, 1) : 0,
            'resultats' => $aggregated,
        ]);
    }

    public function actifs(): JsonResponse
    {
        $surveys = PulseSurvey::where('actif', true)->withCount('responses')->get();
        return response()->json(['data' => $surveys]);
    }
}
