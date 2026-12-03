<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\OnboardingTemplate;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OnboardingTemplateController extends Controller
{
    public function __construct(
        protected AuditService $auditService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = OnboardingTemplate::query();

        if ($request->has('departement')) {
            $query->where('departement', $request->departement);
        }

        return response()->json($query->orderBy('titre')->paginate(min((int) $request->per_page, 100) ?: 20));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'titre' => 'required|string|max:255',
            'description' => 'nullable|string|max:5000',
            'etapes' => 'required|array',
            'etapes.*.titre' => 'required|string|max:255',
            'etapes.*.description' => 'nullable|string|max:2000',
            'etapes.*.duree_jours' => 'nullable|integer|min:0',
            'departement' => 'nullable|string|max:255',
            'est_actif' => 'nullable|boolean',
        ]);

        $template = OnboardingTemplate::create($validated);
        $this->auditService->logCreate($template);

        return response()->json($template, 201);
    }

    public function show(OnboardingTemplate $onboardingTemplate): JsonResponse
    {
        return response()->json($onboardingTemplate);
    }

    public function update(Request $request, OnboardingTemplate $onboardingTemplate): JsonResponse
    {
        $validated = $request->validate([
            'titre' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:5000',
            'etapes' => 'nullable|array',
            'etapes.*.titre' => 'required|string|max:255',
            'etapes.*.description' => 'nullable|string|max:2000',
            'etapes.*.duree_jours' => 'nullable|integer|min:0',
            'departement' => 'nullable|string|max:255',
            'est_actif' => 'nullable|boolean',
        ]);

        $old = $onboardingTemplate->getOriginal();
        $onboardingTemplate->update($validated);
        $this->auditService->logUpdate($onboardingTemplate, $old);

        return response()->json($onboardingTemplate);
    }

    public function destroy(OnboardingTemplate $onboardingTemplate): JsonResponse
    {
        $this->auditService->logDelete($onboardingTemplate);
        $onboardingTemplate->delete();

        return response()->json(['message' => 'Template supprimé.']);
    }
}
