<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Enquete;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EnqueteController extends Controller
{
    public function index(): JsonResponse
    {
        $enquetes = Enquete::with('createur')
            ->latest()
            ->paginate(15);

        return response()->json($enquetes);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'titre' => 'required|string|max:255',
            'description' => 'nullable|string|max:5000',
            'type' => 'nullable|string|in:satisfaction,engagement,climat,feedback,autre',
            'date_debut' => 'required|date',
            'date_fin' => 'required|date|after_or_equal:date_debut',
            'statut' => 'nullable|string|in:brouillon,active,terminee,fermee',
        ]);

        $data['cree_par'] = $request->user()->id;
        $enquete = Enquete::create($data);

        return response()->json($enquete->load('createur'), 201);
    }

    public function show(Enquete $enquete): JsonResponse
    {
        return response()->json($enquete->load('createur'));
    }

    public function update(Request $request, Enquete $enquete): JsonResponse
    {
        $data = $request->validate([
            'titre' => 'sometimes|string|max:255',
            'description' => 'nullable|string|max:5000',
            'type' => 'nullable|string|in:satisfaction,engagement,climat,feedback,autre',
            'date_debut' => 'sometimes|date',
            'date_fin' => 'sometimes|date|after_or_equal:date_debut',
            'statut' => 'nullable|string|in:brouillon,active,terminee,fermee',
        ]);

        $enquete->update($data);

        return response()->json($enquete->load('createur'));
    }

    public function destroy(Enquete $enquete): JsonResponse
    {
        $enquete->delete();
        return response()->json(['message' => 'Enquête supprimée.']);
    }
}
