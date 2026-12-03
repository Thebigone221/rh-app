<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Offboarding;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OffboardingController extends Controller
{
    public function __construct(
        protected AuditService $auditService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = Offboarding::with('employe', 'createur');

        if ($request->has('statut')) {
            $query->where('statut', $request->statut);
        }

        if ($request->has('employe_id')) {
            $query->where('employe_id', $request->employe_id);
        }

        return response()->json($query->orderBy('created_at', 'desc')->paginate(min((int) $request->per_page, 100) ?: 20));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'employe_id' => 'required|exists:employes,id',
            'type' => 'nullable|string|max:255',
            'statut' => 'nullable|in:planifie,en_cours,termine,annule',
            'etapes' => 'nullable|array',
            'date_depart' => 'nullable|date',
            'date_fin' => 'nullable|date|after_or_equal:date_depart',
            'motif' => 'nullable|string|max:2000',
            'notes' => 'nullable|string|max:5000',
        ]);

        $validated['cree_par'] = $request->user()->id;
        $offboarding = Offboarding::create($validated);
        $this->auditService->logCreate($offboarding);

        return response()->json($offboarding->load('employe', 'createur'), 201);
    }

    public function show(Offboarding $offboarding): JsonResponse
    {
        return response()->json($offboarding->load('employe.user', 'createur'));
    }

    public function update(Request $request, Offboarding $offboarding): JsonResponse
    {
        $validated = $request->validate([
            'type' => 'nullable|string|max:255',
            'statut' => 'nullable|in:planifie,en_cours,termine,annule',
            'etapes' => 'nullable|array',
            'progression' => 'nullable|array',
            'date_depart' => 'nullable|date',
            'date_fin' => 'nullable|date|after_or_equal:date_depart',
            'motif' => 'nullable|string|max:2000',
            'notes' => 'nullable|string|max:5000',
            'documents_rendus' => 'nullable|array',
        ]);

        $old = $offboarding->getOriginal();
        $offboarding->update($validated);
        $this->auditService->logUpdate($offboarding, $old);

        return response()->json($offboarding->load('employe', 'createur'));
    }

    public function destroy(Offboarding $offboarding): JsonResponse
    {
        $this->auditService->logDelete($offboarding);
        $offboarding->delete();

        return response()->json(['message' => 'Offboarding supprimé.']);
    }
}
