<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Reconnaissance;
use App\Models\Employe;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReconnaissanceController extends Controller
{
    public function index(): JsonResponse
    {
        $items = Reconnaissance::with(['emetteur', 'destinataire'])->latest()->get();
        return response()->json(['data' => $items]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'destinataire_id' => 'required|exists:employes,id',
            'message' => 'required|string|max:500',
            'badge' => 'sometimes|string|in:superstar,innovation,team_spirit,leadership,client_satisfaction',
        ]);

        $data['emetteur_id'] = $request->user()->id;
        $data['badge'] ??= 'superstar';

        $item = Reconnaissance::create($data);

        return response()->json($item->load(['emetteur', 'destinataire']), 201);
    }

    public function destroy(Reconnaissance $reconnaissance): JsonResponse
    {
        $reconnaissance->delete();
        return response()->json(['message' => 'Supprimé']);
    }

    public function badges(): JsonResponse
    {
        $badges = [
            ['code' => 'superstar', 'label' => 'Superstar', 'icon' => '⭐', 'description' => 'Performance exceptionnelle'],
            ['code' => 'innovation', 'label' => 'Innovation', 'icon' => '💡', 'description' => 'Idée innovante'],
            ['code' => 'team_spirit', 'label' => 'Esprit d\'équipe', 'icon' => '🤝', 'description' => 'Collaboration exemplaire'],
            ['code' => 'leadership', 'label' => 'Leadership', 'icon' => '👑', 'description' => 'Prise d\'initiative'],
            ['code' => 'client_satisfaction', 'label' => 'Satisfaction client', 'icon' => '😊', 'description' => 'Service client remarquable'],
        ];
        return response()->json($badges);
    }
}
