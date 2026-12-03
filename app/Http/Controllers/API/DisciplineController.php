<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Discipline;
use App\Models\Employe;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DisciplineController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Discipline::with('employe', 'createur');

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

        $disciplines = $query->latest()->paginate(min((int) $request->per_page, 100) ?: 15);

        return response()->json($disciplines);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'employe_id' => 'required|exists:employes,id',
            'type' => 'required|string|in:avertissement,suspension,sanction,blame',
            'motif' => 'required|string|max:2000',
            'sanction' => 'nullable|string|max:1000',
            'date' => 'required|date',
            'statut' => 'nullable|string|in:ouverte,cloturee',
        ]);

        $data['cree_par'] = $request->user()->id;
        $discipline = Discipline::create($data);

        return response()->json($discipline->load('employe', 'createur'), 201);
    }

    public function show(Discipline $discipline): JsonResponse
    {
        return response()->json($discipline->load('employe', 'createur'));
    }

    public function update(Request $request, Discipline $discipline): JsonResponse
    {
        $data = $request->validate([
            'type' => 'sometimes|string|in:avertissement,suspension,sanction,blame',
            'motif' => 'sometimes|string|max:2000',
            'sanction' => 'nullable|string|max:1000',
            'date' => 'sometimes|date',
            'statut' => 'nullable|string|in:ouverte,cloturee',
        ]);

        $discipline->update($data);

        return response()->json($discipline->load('employe', 'createur'));
    }

    public function destroy(Discipline $discipline): JsonResponse
    {
        $discipline->delete();
        return response()->json(['message' => 'Supprimé']);
    }
}
