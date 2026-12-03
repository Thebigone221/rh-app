<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Contrat;
use App\Models\Referentiel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContratController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json(
            Contrat::with('employe')->latest()->paginate(min((int) $request->per_page, 100) ?: 15)
        );
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'employe_id' => 'required|exists:employes,id',
            'type' => 'required|in:CDI,CDD,Stage,Freelance',
            'date_debut' => 'required|date',
            'date_fin' => 'nullable|date|after_or_equal:date_debut',
            'salaire' => 'required|numeric|min:0',
        ]);
        return response()->json(Contrat::create($data), 201);
    }

    public function show(Contrat $contrat): JsonResponse
    {
        return response()->json($contrat->load('employe'));
    }

    public function update(Request $request, Contrat $contrat): JsonResponse
    {
        $validated = $request->validate([
            'employe_id' => 'sometimes|exists:employes,id',
            'type' => 'sometimes|in:CDI,CDD,Stage,Freelance',
            'date_debut' => 'sometimes|date',
            'date_fin' => 'nullable|date|after_or_equal:date_debut',
            'salaire' => 'sometimes|numeric|min:0',
        ]);
        $contrat->update($validated);
        return response()->json($contrat);
    }

    public function destroy(Contrat $contrat): JsonResponse
    {
        $contrat->delete();
        return response()->json(['message' => 'Supprimé']);
    }

    public function typesContrat(): JsonResponse
    {
        $types = Referentiel::ofType('types_contrat')->get(['id', 'code', 'libelle']);
        if ($types->isNotEmpty()) {
            return response()->json($types);
        }
        return response()->json([
            ['id' => 1, 'code' => 'CDI', 'libelle' => 'CDI'],
            ['id' => 2, 'code' => 'CDD', 'libelle' => 'CDD'],
            ['id' => 3, 'code' => 'Stage', 'libelle' => 'Stage'],
            ['id' => 4, 'code' => 'Freelance', 'libelle' => 'Freelance'],
        ]);
    }
}
