<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\EmployeResource;
use App\Models\Employe;
use App\Models\Evaluation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class EmployeController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Employe::with('departement', 'user');

        if ($request->has('statut')) {
            $query->where('statut', $request->statut);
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

        $employes = $query->paginate($request->per_page ?? 15);

        return EmployeResource::collection($employes);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'matricule' => 'required|string|unique:employes',
            'nom' => 'required|string|max:255',
            'prenom' => 'required|string|max:255',
            'email' => 'required|string|email|unique:employes',
            'telephone' => 'nullable|string|max:20',
            'date_naissance' => 'nullable|date',
            'lieu_naissance' => 'nullable|string|max:255',
            'sexe' => 'nullable|in:M,F',
            'nationalite' => 'nullable|string|max:100',
            'adresse' => 'nullable|string',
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

        $employe = Employe::create($validated);

        return response()->json(new EmployeResource($employe->load('departement')), 201);
    }

    public function show(Employe $employe): EmployeResource
    {
        return new EmployeResource($employe->load('departement', 'user', 'contrats', 'evaluations', 'predictions'));
    }

    public function update(Request $request, Employe $employe): EmployeResource
    {
        $validated = $request->validate([
            'matricule' => 'nullable|string|unique:employes,matricule,' . $employe->id,
            'nom' => 'nullable|string|max:255',
            'prenom' => 'nullable|string|max:255',
            'email' => 'nullable|string|email|unique:employes,email,' . $employe->id,
            'telephone' => 'nullable|string|max:20',
            'date_naissance' => 'nullable|date',
            'lieu_naissance' => 'nullable|string|max:255',
            'sexe' => 'nullable|in:M,F',
            'nationalite' => 'nullable|string|max:100',
            'adresse' => 'nullable|string',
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

        $employe->update($validated);

        return new EmployeResource($employe->load('departement'));
    }

    public function destroy(Employe $employe): JsonResponse
    {
        $employe->update(['statut' => 'termine']);

        return response()->json(['message' => 'Employé désactivé.']);
    }

    public function evaluations(Employe $employe): AnonymousResourceCollection
    {
        return \App\Http\Resources\EmployeResource::collection(
            $employe->evaluations()->with('evaluateur')->paginate(15)
        );
    }

    public function storeEvaluation(Request $request, Employe $employe): JsonResponse
    {
        $validated = $request->validate([
            'date' => 'required|date',
            'objectifs' => 'nullable|array',
            'commentaires' => 'nullable|string',
            'score' => 'nullable|numeric|min:0|max:100',
        ]);

        $validated['employe_id'] = $employe->id;
        $validated['evaluateur_id'] = $request->user()->id;

        $evaluation = Evaluation::create($validated);

        $employe->update([
            'score_performance' => $evaluation->score,
            'derniere_evaluation' => $evaluation->date,
        ]);

        return response()->json($evaluation, 201);
    }

    public function conges(Employe $employe): AnonymousResourceCollection
    {
        return \App\Http\Resources\EmployeResource::collection(
            $employe->conges()->with('validateur')->paginate(15)
        );
    }
}
