<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\CongeResource;
use App\Http\Resources\EmployeResource;
use App\Http\Resources\EvaluationResource;
use App\Models\Employe;
use App\Models\Evaluation;
use App\Models\User;
use App\Notifications\EmployeInvite;
use App\Notifications\EvaluationAFaire;
use App\Services\AuditService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class EmployeController extends Controller
{
    public function __construct(
        protected AuditService $auditService
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();
        $query = Employe::with('departement', 'user', 'manager');

        if ($user->hasRole('Manager')) {
            $query->where('manager_id', $user->id);
        }

        if ($request->filled('statut')) {
            $query->where('statut', $request->statut);
        } elseif (!$request->has('statut')) {
            $query->where('statut', '!=', 'termine');
        }
        if ($request->has('departement_id')) {
            $query->where('departement_id', $request->departement_id);
        }
        if ($request->has('poste')) {
            $query->where('poste', 'like', "%{$request->poste}%");
        }
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nom', 'like', "%{$search}%")
                  ->orWhere('prenom', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('matricule', 'like', "%{$search}%");
            });
        }

        $employes = $query->paginate(min((int) $request->per_page, 100) ?: 15);

        return EmployeResource::collection($employes);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'matricule' => 'required|string|max:50|unique:employes',
            'nom' => 'required|string|max:255',
            'prenom' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:employes',
            'telephone' => 'nullable|string|max:20',
            'date_naissance' => 'nullable|date',
            'lieu_naissance' => 'nullable|string|max:255',
            'sexe' => 'nullable|in:M,F',
            'nationalite' => 'nullable|string|max:100',
            'adresse' => 'nullable|string|max:500',
            'ville' => 'nullable|string|max:255',
            'pays' => 'nullable|string|max:255',
            'date_embauche' => 'required|date',
            'statut' => 'nullable|in:actif,conge,suspendu,termine',
            'poste' => 'required|string|max:255',
            'departement_id' => 'nullable|exists:departements,id',
            'salaire_base' => 'nullable|numeric|min:0',
            'type_contrat' => 'nullable|in:CDI,CDD,Stage,Freelance',
            'competences' => 'nullable|array',
            'certifications' => 'nullable|array',
            'langues' => 'nullable|array',
        ]);

        $user = $request->user();
        if ($user->hasRole('Manager')) {
            $validated['manager_id'] = $user->id;
        }

        $employe = Employe::create($validated);
        $this->auditService->logCreate($employe);

        return response()->json(new EmployeResource($employe->load('departement', 'manager')), 201);
    }

    public function show(Employe $employe): EmployeResource
    {
        $user = request()->user();
        if ($user->hasRole('Manager') && $employe->manager_id !== $user->id) {
            abort(403, 'Accès non autorisé.');
        }
        if ($user->hasRole('Employe')) {
            $employeRecord = Employe::where('user_id', $user->id)->first();
            if (!$employeRecord || $employe->id !== $employeRecord->id) {
                abort(403, 'Accès non autorisé.');
            }
        }

        return new EmployeResource($employe->load('departement', 'user', 'manager', 'contrats', 'evaluations', 'predictions', 'bulletins'));
    }

    public function update(Request $request, Employe $employe): EmployeResource
    {
        $user = $request->user();
        if ($user->hasRole('Manager') && $employe->manager_id !== $user->id) {
            abort(403, 'Accès non autorisé.');
        }

        $validated = $request->validate([
            'matricule' => 'nullable|string|max:50|unique:employes,matricule,' . $employe->id,
            'nom' => 'nullable|string|max:255',
            'prenom' => 'nullable|string|max:255',
            'email' => 'nullable|string|email|max:255|unique:employes,email,' . $employe->id,
            'telephone' => 'nullable|string|max:20',
            'date_naissance' => 'nullable|date',
            'lieu_naissance' => 'nullable|string|max:255',
            'sexe' => 'nullable|in:M,F',
            'nationalite' => 'nullable|string|max:100',
            'adresse' => 'nullable|string|max:500',
            'ville' => 'nullable|string|max:255',
            'pays' => 'nullable|string|max:255',
            'date_embauche' => 'nullable|date',
            'statut' => 'nullable|in:actif,conge,suspendu,termine',
            'poste' => 'nullable|string|max:255',
            'departement_id' => 'nullable|exists:departements,id',
            'salaire_base' => 'nullable|numeric|min:0',
            'type_contrat' => 'nullable|in:CDI,CDD,Stage,Freelance',
            'competences' => 'nullable|array',
            'certifications' => 'nullable|array',
            'langues' => 'nullable|array',
        ]);

        $old = $employe->getOriginal();
        $employe->update($validated);
        $this->auditService->logUpdate($employe, $old);

        return new EmployeResource($employe->load('departement', 'manager'));
    }

    public function destroy(Employe $employe): JsonResponse
    {
        $old = $employe->getOriginal();
        $employe->update(['statut' => 'termine']);
        $this->auditService->logUpdate($employe, $old);

        return response()->json(['message' => 'Employé désactivé.']);
    }

    public function invite(Request $request, Employe $employe): JsonResponse
    {
        if ($employe->user_id) {
            return response()->json(['message' => 'Cet employé a déjà un compte utilisateur.'], 422);
        }

        $validated = $request->validate([
            'email' => 'required|email|unique:users,email|unique:employes,email',
        ]);

        $password = \Illuminate\Support\Str::random(12);
        $user = User::create([
            'name' => $employe->full_name,
            'email' => $validated['email'],
            'password' => Hash::make($password),
        ]);
        $user->assignRole('Employe');

        $employe->update(['user_id' => $user->id]);
        $this->auditService->log('invite', $employe, oldValues: ['user_id' => $employe->getOriginal('user_id')], newValues: ['user_id' => $user->id]);

        try {
            $user->notify(new EmployeInvite($employe, $password));
        } catch (\Exception $e) {
        }

        return response()->json([
            'message' => 'Invitation envoyée avec succès.',
        ]);
    }

    public function evaluations(Employe $employe): AnonymousResourceCollection
    {
        $user = request()->user();
        if ($user->hasRole('Manager') && $employe->manager_id !== $user->id) {
            abort(403, 'Accès non autorisé.');
        }

        return EvaluationResource::collection(
            $employe->evaluations()->with('evaluateur')->paginate(15)
        );
    }

    public function storeEvaluation(Request $request, Employe $employe): JsonResponse
    {
        $user = $request->user();
        if ($user->hasRole('Manager') && $employe->manager_id !== $user->id) {
            abort(403, 'Accès non autorisé.');
        }

        $validated = $request->validate([
            'date' => 'required|date',
            'objectifs' => 'nullable|array',
            'commentaires' => 'nullable|string|max:2000',
            'score' => 'nullable|numeric|min:0|max:100',
        ]);

        $validated['employe_id'] = $employe->id;
        $validated['evaluateur_id'] = $user->id;

        $evaluation = Evaluation::create($validated);

        $employe->update([
            'score_performance' => $evaluation->score,
            'derniere_evaluation' => $evaluation->date,
        ]);

        $this->auditService->logCreate($evaluation);

        if ($employe->user) {
            $employe->user->notify(new EvaluationAFaire($evaluation));
        }

        return response()->json($evaluation, 201);
    }

    public function conges(Employe $employe): AnonymousResourceCollection
    {
        $user = request()->user();
        if ($user->hasRole('Manager') && $employe->manager_id !== $user->id) {
            abort(403, 'Accès non autorisé.');
        }

        return CongeResource::collection(
            $employe->conges()->with('validateur')->paginate(15)
        );
    }
}
