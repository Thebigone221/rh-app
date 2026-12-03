<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\EvaluationCycle;
use App\Models\Evaluation;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EvaluationCycleController extends Controller
{
    public function __construct(
        protected AuditService $auditService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = EvaluationCycle::withCount('evaluations');

        if ($request->has('statut')) {
            $query->where('statut', $request->statut);
        }

        $cycles = $query->orderBy('date_debut', 'desc')->paginate(min((int) $request->per_page, 100) ?: 20);

        return response()->json($cycles);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'titre' => 'required|string|max:255',
            'description' => 'nullable|string',
            'type' => 'required|in:trimestriel,semestriel,annuel',
            'date_debut' => 'required|date',
            'date_fin' => 'required|date|after:date_debut',
            'statut' => 'nullable|in:planifie,en_cours,termine,annule',
        ]);

        $validated['cree_par'] = $request->user()->id;
        $cycle = EvaluationCycle::create($validated);
        $this->auditService->logCreate($cycle);

        return response()->json($cycle, 201);
    }

    public function show(EvaluationCycle $evaluationCycle): JsonResponse
    {
        return response()->json(
            $evaluationCycle->loadCount('evaluations')
        );
    }

    public function update(Request $request, EvaluationCycle $evaluationCycle): JsonResponse
    {
        $validated = $request->validate([
            'titre' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'type' => 'nullable|in:trimestriel,semestriel,annuel',
            'date_debut' => 'nullable|date',
            'date_fin' => 'nullable|date|after:date_debut',
            'statut' => 'nullable|in:planifie,en_cours,termine,annule',
        ]);

        $old = $evaluationCycle->getOriginal();
        $evaluationCycle->update($validated);
        $this->auditService->logUpdate($evaluationCycle, $old);

        return response()->json($evaluationCycle);
    }

    public function destroy(EvaluationCycle $evaluationCycle): JsonResponse
    {
        // Unlink evaluations before deleting
        Evaluation::where('cycle_id', $evaluationCycle->id)->update(['cycle_id' => null]);

        $this->auditService->logDelete($evaluationCycle);
        $evaluationCycle->delete();

        return response()->json(['message' => 'Cycle supprimé.']);
    }

    public function employees(Request $request, EvaluationCycle $evaluationCycle): JsonResponse
    {
        $evaluations = $evaluationCycle->evaluations()
            ->with('employe', 'evaluateur')
            ->paginate(min((int) $request->per_page, 100) ?: 20);

        return response()->json($evaluations);
    }
}
