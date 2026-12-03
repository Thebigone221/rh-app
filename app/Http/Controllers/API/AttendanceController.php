<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Employe;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Employe::with('departement');

        $user = $request->user();
        if ($user->hasRole('Employe')) {
            $query->where('user_id', $user->id);
        } elseif ($user->hasRole('Manager')) {
            $query->where('manager_id', $user->id);
        }

        $employes = $query->get()->map(fn($e) => [
            'id' => $e->id,
            'employe' => ['full_name' => $e->prenom . ' ' . $e->nom],
            'departement' => $e->departement ? ['nom' => $e->departement->nom] : null,
            'date' => now()->format('Y-m-d'),
            'statut' => $e->statut === 'actif' ? 'present' : 'absent',
        ]);

        $totalQuery = Employe::query();
        return response()->json([
            'data' => $employes,
            'stats' => [
                'total' => (clone $totalQuery)->count(),
                'present' => (clone $totalQuery)->where('statut', 'actif')->count(),
                'absent' => (clone $totalQuery)->where('statut', '!=', 'actif')->count(),
                'conge' => (clone $totalQuery)->where('statut', 'conge')->count(),
            ],
        ]);
    }
}
