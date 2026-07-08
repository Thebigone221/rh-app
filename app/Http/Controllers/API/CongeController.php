<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Conge;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CongeController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Conge::with('employe', 'validateur');

        if ($request->has('statut')) {
            $query->where('statut', $request->statut);
        }
        if ($request->has('employe_id')) {
            $query->where('employe_id', $request->employe_id);
        }
        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        $conges = $query->paginate($request->per_page ?? 15);

        return \App\Http\Resources\EmployeResource::collection($conges);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'employe_id' => 'required|exists:employes,id',
            'type' => 'required|in:annuel,maladie,maternite,exceptionnel,sans_solde',
            'date_debut' => 'required|date',
            'date_fin' => 'required|date|after_or_equal:date_debut',
            'motif' => 'nullable|string',
        ]);

        $from = \Carbon\Carbon::parse($validated['date_debut']);
        $to = \Carbon\Carbon::parse($validated['date_fin']);
        $validated['duree'] = $from->diffInDays($to) + 1;

        $conge = Conge::create($validated);

        return response()->json($conge->load('employe', 'validateur'), 201);
    }

    public function show(Conge $conge): JsonResponse
    {
        return response()->json($conge->load('employe', 'validateur'));
    }

    public function update(Request $request, Conge $conge): JsonResponse
    {
        $validated = $request->validate([
            'type' => 'nullable|in:annuel,maladie,maternite,exceptionnel,sans_solde',
            'date_debut' => 'nullable|date',
            'date_fin' => 'nullable|date|after_or_equal:date_debut',
            'motif' => 'nullable|string',
        ]);

        if (isset($validated['date_debut']) && isset($validated['date_fin'])) {
            $from = \Carbon\Carbon::parse($validated['date_debut']);
            $to = \Carbon\Carbon::parse($validated['date_fin']);
            $validated['duree'] = $from->diffInDays($to) + 1;
        }

        $conge->update($validated);

        return response()->json($conge->load('employe', 'validateur'));
    }

    public function updateStatus(Request $request, Conge $conge): JsonResponse
    {
        $validated = $request->validate([
            'statut' => 'required|in:approuve,refuse',
        ]);

        $conge->update([
            'statut' => $validated['statut'],
            'valide_par' => $request->user()->id,
        ]);

        if ($validated['statut'] === 'approuve') {
            $conge->employe->update(['statut' => 'conge']);
        }

        return response()->json($conge->load('employe', 'validateur'));
    }
}
