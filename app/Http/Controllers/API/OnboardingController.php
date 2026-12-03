<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Employe;
use App\Models\Onboarding;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OnboardingController extends Controller
{
    public function __construct(
        protected AuditService $auditService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = Onboarding::with('employe', 'template', 'createur');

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
            'template_id' => 'nullable|exists:onboarding_templates,id',
            'statut' => 'nullable|in:en_attente,en_cours,termine,annule',
            'etapes' => 'nullable|array',
            'date_debut' => 'nullable|date',
            'date_fin' => 'nullable|date|after_or_equal:date_debut',
            'notes' => 'nullable|string|max:5000',
        ]);

        $validated['cree_par'] = $request->user()->id;
        $onboarding = Onboarding::create($validated);

        // If a template is specified, load its steps
        if ($onboarding->template_id && !$onboarding->etapes) {
            $template = $onboarding->template;
            if ($template) {
                $onboarding->etapes = $template->etapes;
                $onboarding->save();
            }
        }

        $this->auditService->logCreate($onboarding);

        return response()->json($onboarding->load('employe', 'template', 'createur'), 201);
    }

    public function show(Onboarding $onboarding): JsonResponse
    {
        return response()->json($onboarding->load('employe.user', 'template', 'createur'));
    }

    public function update(Request $request, Onboarding $onboarding): JsonResponse
    {
        $validated = $request->validate([
            'statut' => 'nullable|in:en_attente,en_cours,termine,annule',
            'etapes' => 'nullable|array',
            'progression' => 'nullable|array',
            'date_debut' => 'nullable|date',
            'date_fin' => 'nullable|date|after_or_equal:date_debut',
            'notes' => 'nullable|string|max:5000',
        ]);

        $old = $onboarding->getOriginal();
        $onboarding->update($validated);
        $this->auditService->logUpdate($onboarding, $old);

        return response()->json($onboarding->load('employe', 'template', 'createur'));
    }

    public function destroy(Onboarding $onboarding): JsonResponse
    {
        $this->auditService->logDelete($onboarding);
        $onboarding->delete();

        return response()->json(['message' => 'Onboarding supprimé.']);
    }
}
