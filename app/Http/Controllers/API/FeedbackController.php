<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Employe;
use App\Models\Feedback;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FeedbackController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Feedback::with(['emetteur', 'destinataire']);

        if ($request->has('destinataire_id')) {
            $query->where('destinataire_id', $request->destinataire_id);
        }
        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        return response()->json(['data' => $query->latest()->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'destinataire_id' => 'required|exists:employes,id',
            'message' => 'required|string|max:2000',
            'note' => 'nullable|integer|min:1|max:5',
            'type' => 'sometimes|in:continu,360,1_1',
        ]);

        $data['emetteur_id'] = $request->user()->id;

        return response()->json(Feedback::create($data)->load(['emetteur', 'destinataire']), 201);
    }

    public function destroy(Feedback $feedback): JsonResponse
    {
        $feedback->delete();
        return response()->json(['message' => 'Supprimé']);
    }

    public function stats(): JsonResponse
    {
        $avg = Feedback::avg('note');
        $total = Feedback::count();
        $byType = Feedback::selectRaw('type, count(*) as total')->groupBy('type')->pluck('total', 'type');

        return response()->json([
            'moyenne' => $avg ? round($avg, 1) : null,
            'total' => $total,
            'par_type' => $byType,
        ]);
    }

    public function employeStats(Employe $employe): JsonResponse
    {
        $feedbacks = $employe->feedbacks()->with('emetteur')->latest()->get();
        $moyenne = $feedbacks->avg('note');

        return response()->json([
            'total' => $feedbacks->count(),
            'moyenne' => $moyenne ? round($moyenne, 1) : null,
            'feedbacks' => $feedbacks,
        ]);
    }
}
