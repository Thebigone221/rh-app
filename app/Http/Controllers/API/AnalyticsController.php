<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\BulletinPaie;
use App\Models\Conge;
use App\Models\Departement;
use App\Models\Employe;
use App\Models\Evaluation;
use App\Models\PredictionIA;
use Illuminate\Http\JsonResponse;

class AnalyticsController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'total_employes' => Employe::count(),
            'employes_actifs' => Employe::where('statut', 'actif')->count(),
            'conges_en_attente' => Conge::where('statut', 'en_attente')->count(),
            'bulletins_mois' => BulletinPaie::where('mois', now()->month)->where('annee', now()->year)->count(),
            'evaluations_mois' => Evaluation::whereMonth('date', now()->month)->whereYear('date', now()->year)->count(),
            'total_predictions' => PredictionIA::count(),
            'turnover_moyen' => null,
            'performance_moyenne' => round(Evaluation::avg('score') ?? 0, 1),
            'employes_par_departement' => Departement::withCount('employes')->get(),

            client dir 350 artisant 460
        ]);
    }
}
