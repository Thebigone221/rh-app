<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Employe;
use App\Models\Evaluation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EvaluationListController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Evaluation::with('employe', 'evaluateur');

        $user = $request->user();
        if ($user->hasRole('Employe')) {
            $employe = Employe::where('user_id', $user->id)->first();
            if ($employe) {
                $query->where('employe_id', $employe->id);
            }
        } elseif ($user->hasRole('Manager')) {
            $employeIds = Employe::where('manager_id', $user->id)->pluck('id');
            $query->whereIn('employe_id', $employeIds);
        }

        return response()->json($query->latest()->paginate(15));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'employe_id' => 'required|exists:employes,id',
            'date' => 'required|date',
            'score' => 'required|numeric|min:0|max:100',
            'commentaires' => 'nullable|string|max:2000',
            'objectifs' => 'nullable|array',
            'objectifs.*' => 'string|max:1000',
            'statut' => 'nullable|string|in:planifie,en_cours,termine,annule',
        ]);

        $validated['evaluateur_id'] = $request->user()->id;

        $evaluation = Evaluation::create($validated);

        return response()->json($evaluation->load('employe', 'evaluateur'), 201);
    }

    public function destroy(Evaluation $evaluation): JsonResponse
    {
        $evaluation->delete();
        return response()->json(['message' => 'Évaluation supprimée.']);
    }
}
