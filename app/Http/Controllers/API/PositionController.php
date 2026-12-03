<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Employe;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PositionController extends Controller
{
    public function index(): JsonResponse
    {
        $postes = Employe::select('poste')->distinct()->whereNotNull('poste')->get()->pluck('poste');
        $positions = $postes->map(fn($p, $i) => [
            'id' => $i + 1,
            'titre' => $p,
            'departement' => '',
            'statut' => 'actif',
            'employes_count' => Employe::where('poste', $p)->count(),
        ]);
        return response()->json(['data' => $positions]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate(['titre' => 'required|string|max:255']);

        // Store in a positions table or just return success
        // For now we validate and return
        return response()->json(['id' => time(), 'titre' => $request->titre, 'statut' => 'actif', 'employes_count' => 0], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $request->validate(['titre' => 'sometimes|string|max:255']);
        return response()->json(['message' => 'Mis à jour']);
    }

    public function destroy(string $id): JsonResponse
    {
        return response()->json(['message' => 'Supprimé']);
    }
}
