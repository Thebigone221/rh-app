<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Referentiel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReferentielController extends Controller
{
    public function index(string $type): JsonResponse
    {
        return response()->json(Referentiel::ofType($type)->orderBy('libelle')->get());
    }

    public function store(Request $request, string $type): JsonResponse
    {
        $data = $request->validate([
            'code' => 'required|string|max:50',
            'libelle' => 'required|string|max:255',
        ]);

        $data['type'] = $type;
        $item = Referentiel::create($data);

        return response()->json($item, 201);
    }

    public function update(Request $request, string $type, Referentiel $referentiel): JsonResponse
    {
        $data = $request->validate([
            'code' => 'sometimes|string|max:50',
            'libelle' => 'sometimes|string|max:255',
        ]);

        $referentiel->update($data);

        return response()->json($referentiel);
    }

    public function destroy(string $type, Referentiel $referentiel): JsonResponse
    {
        $referentiel->delete();
        return response()->json(['message' => 'Supprimé']);
    }
}
