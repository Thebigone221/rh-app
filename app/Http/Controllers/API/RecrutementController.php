<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\CandidatResource;
use App\Models\Candidat;
use App\Models\OffreRecrutement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use App\Services\AuditService;
use App\Http\Resources\OffreResource;

class RecrutementController extends Controller
{
    public function __construct(protected AuditService $auditService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $query = OffreRecrutement::with('departement');

        if ($request->has('statut')) {
            $query->where('statut', $request->statut);
        }
        if ($request->has('departement_id')) {
            $query->where('departement_id', $request->departement_id);
        }

        $offres = $query->paginate(min((int) $request->per_page, 100) ?: 15);

        return OffreResource::collection($offres);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'titre' => 'required|string|max:255',
            'description' => 'required|string|max:10000',
            'departement_id' => 'nullable|exists:departements,id',
            'type_contrat' => 'required|in:CDI,CDD,Stage,Freelance',
            'experience_requise' => 'nullable|string|max:1000',
            'competences_requises' => 'nullable|array',
            'salaire_propose' => 'nullable|numeric|min:0',
            'date_publication' => 'nullable|date',
            'date_limite' => 'nullable|date|after_or_equal:date_publication',
        ]);

        $offre = OffreRecrutement::create($validated);
        $this->auditService->logCreate($offre);

        return response()->json($offre->load('departement'), 201);
    }

    public function show(OffreRecrutement $offre): JsonResponse
    {
        return response()->json($offre->load('departement', 'candidats'));
    }

    public function update(Request $request, OffreRecrutement $offre): JsonResponse
    {
        $validated = $request->validate([
            'titre' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:10000',
            'departement_id' => 'nullable|exists:departements,id',
            'type_contrat' => 'nullable|in:CDI,CDD,Stage,Freelance',
            'experience_requise' => 'nullable|string|max:1000',
            'competences_requises' => 'nullable|array',
            'salaire_propose' => 'nullable|numeric|min:0',
            'date_publication' => 'nullable|date',
            'date_limite' => 'nullable|date|after_or_equal:date_publication',
            'statut' => 'nullable|in:ouvert,ferme,annule',
        ]);

        $old = $offre->getOriginal();
        $offre->update($validated);
        $this->auditService->logUpdate($offre, $old);

        return response()->json($offre->load('departement'));
    }

    public function destroy(OffreRecrutement $offre): JsonResponse
    {
        $this->auditService->logDelete($offre);
        $offre->update(['statut' => 'annule']);

        return response()->json(['message' => 'Offre annulée.']);
    }

    public function storeCandidat(Request $request, OffreRecrutement $offre): JsonResponse
    {
        $validated = $request->validate([
            'nom' => 'required|string|max:255',
            'prenom' => 'required|string|max:255',
            'email' => 'required|string|email|max:255',
            'telephone' => 'nullable|string|max:20',
            'cv' => 'nullable|file|mimes:pdf,doc,docx,txt|max:10240',
            'lettre' => 'nullable|file|mimes:pdf,doc,docx,txt|max:10240',
        ]);

        $data = [
            'offre_id' => $offre->id,
            'nom' => $validated['nom'],
            'prenom' => $validated['prenom'],
            'email' => $validated['email'],
            'telephone' => $validated['telephone'] ?? null,
        ];

        if ($request->hasFile('cv')) {
            $data['cv_path'] = $request->file('cv')->store('cvs', 'public');
        }
        if ($request->hasFile('lettre')) {
            $data['lettre_path'] = $request->file('lettre')->store('lettres', 'public');
        }

        $candidat = Candidat::create($data);
        $this->auditService->logCreate($candidat);

        return response()->json(new CandidatResource($candidat), 201);
    }

    public function analyzeOffre(OffreRecrutement $offre): JsonResponse
    {
        // Appel au service IA pour l'analyse - à implémenter avec le service Python
        return response()->json([
            'message' => 'Analyse déclenchée. Les résultats seront disponibles prochainement.',
            'offre_id' => $offre->id,
        ]);
    }

    public function indexCandidats(Request $request): AnonymousResourceCollection
    {
        $query = Candidat::with('offre');

        if ($request->has('statut')) {
            $query->where('statut', $request->statut);
        }
        if ($request->has('offre_id')) {
            $query->where('offre_id', $request->offre_id);
        }

        $candidats = $query->paginate(min((int) $request->per_page, 100) ?: 15);

        return CandidatResource::collection($candidats);
    }

    public function showCandidat(Candidat $candidat): CandidatResource
    {
        return new CandidatResource($candidat->load('offre'));
    }
}
