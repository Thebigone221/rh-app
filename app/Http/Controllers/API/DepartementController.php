<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\DepartementResource;
use App\Models\Departement;
use App\Models\Employe;
use Illuminate\Http\Request;

class DepartementController extends Controller
{
    public function index()
    {
        return DepartementResource::collection(
            Departement::with('responsable')->withCount('employes')->get()
        );
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nom' => 'required|string|max:255|unique:departements,nom',
            'description' => 'nullable|string|max:1000',
            'responsable_id' => 'nullable|exists:users,id',
        ]);

        $departement = Departement::create($validated);

        return new DepartementResource($departement->load('responsable'));
    }

    public function update(Request $request, Departement $departement)
    {
        $validated = $request->validate([
            'nom' => 'required|string|max:255|unique:departements,nom,' . $departement->id,
            'description' => 'nullable|string|max:1000',
            'responsable_id' => 'nullable|exists:users,id',
        ]);

        $departement->update($validated);

        return new DepartementResource($departement->fresh()->load('responsable'));
    }

    public function organigramme()
    {
        $departements = Departement::with('responsable', 'employes')->get();

        $tree = $departements->map(function ($dep) {
            return [
                'id' => $dep->id,
                'nom' => $dep->nom,
                'responsable' => $dep->responsable ? [
                    'id' => $dep->responsable->id,
                    'name' => $dep->responsable->name,
                    'email' => $dep->responsable->email,
                    'avatar_url' => $dep->responsable->avatar_url,
                ] : null,
                'employes' => $dep->employes->map(fn($e) => [
                    'id' => $e->id,
                    'full_name' => $e->full_name,
                    'poste' => $e->poste,
                    'matricule' => $e->matricule,
                ]),
                'effectif' => $dep->employes->count(),
            ];
        });

        return response()->json($tree);
    }

    public function destroy(Departement $departement)
    {
        if ($departement->employes()->exists()) {
            return response()->json(['message' => 'Impossible de supprimer un département qui contient des employés.'], 422);
        }

        $departement->delete();

        return response()->json(['message' => 'Département supprimé.']);
    }
}
