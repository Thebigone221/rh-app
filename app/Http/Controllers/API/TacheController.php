<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Employe;
use App\Models\Tache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TacheController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Tache::with('assignee', 'createur');

        $user = $request->user();
        if ($user->hasRole('Employe')) {
            $employe = Employe::where('user_id', $user->id)->first();
            if ($employe) {
                $query->where('assignee_id', $employe->id);
            }
        } elseif ($user->hasRole('Manager')) {
            $employeIds = Employe::where('manager_id', $user->id)->pluck('id');
            $query->whereIn('assignee_id', $employeIds);
        }

        if ($request->filled('statut')) {
            $query->where('statut', $request->statut);
        }
        if ($request->filled('assignee_id')) {
            $query->where('assignee_id', $request->assignee_id);
        }
        return response()->json($query->latest()->get());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'titre' => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
            'statut' => 'nullable|string|in:a_faire,en_cours,en_revue,termine',
            'priorite' => 'nullable|string|in:haute,moyenne,basse',
            'assignee_id' => 'nullable|exists:employes,id',
            'date_echeance' => 'nullable|date',
        ]);

        $data['cree_par'] = $request->user()->id;
        $tache = Tache::create($data);
        return response()->json($tache->load('assignee', 'createur'), 201);
    }

    public function show(Tache $tache): JsonResponse
    {
        return response()->json($tache->load('assignee', 'createur'));
    }

    public function update(Request $request, Tache $tache): JsonResponse
    {
        $data = $request->validate([
            'titre' => 'sometimes|string|max:255',
            'description' => 'nullable|string|max:2000',
            'statut' => 'sometimes|string|in:a_faire,en_cours,en_revue,termine',
            'priorite' => 'sometimes|string|in:haute,moyenne,basse',
            'assignee_id' => 'nullable|exists:employes,id',
            'date_echeance' => 'nullable|date',
        ]);

        $tache->update($data);
        return response()->json($tache->load('assignee', 'createur'));
    }

    public function destroy(Tache $tache): JsonResponse
    {
        $tache->delete();
        return response()->json(['message' => 'Supprimé']);
    }

    public function updateStatut(Request $request, Tache $tache): JsonResponse
    {
        $data = $request->validate([
            'statut' => 'required|string|in:a_faire,en_cours,en_revue,termine',
        ]);
        $tache->update(['statut' => $data['statut']]);
        return response()->json($tache->load('assignee', 'createur'));
    }
}
