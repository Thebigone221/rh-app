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
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->hasRole('Employe')) {
            return $this->employeDashboard($user);
        }

        if ($user->hasRole('Manager')) {
            return $this->managerDashboard($user);
        }

        return $this->adminDashboard();
    }

    private function employeDashboard($user): JsonResponse
    {
        $employe = Employe::with('departement', 'user')->where('user_id', $user->id)->first();

        if (!$employe) {
            return response()->json([
                'role' => 'employe',
                'nom' => $user->name,
                'message' => 'Aucune fiche employé associée.',
            ]);
        }

        $bulletins = BulletinPaie::where('employe_id', $employe->id)->latest()->take(5)->get();
        $conges = Conge::where('employe_id', $employe->id)->latest()->take(5)->get();
        $evaluations = Evaluation::where('employe_id', $employe->id)->latest()->take(5)->get();
        $bulletinsCount = BulletinPaie::where('employe_id', $employe->id)->count();
        $congesAttente = Conge::where('employe_id', $employe->id)->where('statut', 'en_attente')->count();

        return response()->json([
            'role' => 'employe',
            'employe' => $employe->load('departement'),
            'bulletins_count' => $bulletinsCount,
            'conges_attente' => $congesAttente,
            'bulletins' => $bulletins,
            'conges' => $conges,
            'evaluations' => $evaluations,
        ]);
    }

    private function managerDashboard($user): JsonResponse
    {
        $ids = Employe::where('manager_id', $user->id)->pluck('id');
        $totalEquipe = $ids->count();
        $actifs = Employe::whereIn('id', $ids)->where('statut', 'actif')->count();

        $congesAttente = Conge::whereIn('employe_id', $ids)
            ->where('statut', 'en_attente')->count();

        $bulletinsMois = BulletinPaie::whereIn('employe_id', $ids)
            ->where('mois', now()->month)->where('annee', now()->year)->count();

        $equipe = Employe::whereIn('id', $ids)->with('departement', 'user')->get();
        $derniersConges = Conge::whereIn('employe_id', $ids)
            ->with('employe')->latest()->take(5)->get();

        return response()->json([
            'role' => 'manager',
            'total_equipe' => $totalEquipe,
            'equipe_actifs' => $actifs,
            'conges_attente' => $congesAttente,
            'bulletins_mois' => $bulletinsMois,
            'equipe' => $equipe,
            'derniers_conges' => $derniersConges,
        ]);
    }

    private function adminDashboard(): JsonResponse
    {
        $totalEmployes = Employe::count();
        $actifs = Employe::where('statut', 'actif')->count();
        $enConge = Employe::where('statut', 'conge')->count();
        $suspendus = Employe::where('statut', 'suspendu')->count();
        $termines = Employe::where('statut', 'termine')->count();

        $congesEnAttente = Conge::where('statut', 'en_attente')->count();

        $bulletinsMois = BulletinPaie::where('mois', now()->month)
            ->where('annee', now()->year)->count();

        $evaluationsMois = Evaluation::whereMonth('date', now()->month)
            ->whereYear('date', now()->year)->count();

        $derniersConges = Conge::with('employe')
            ->latest()->take(5)->get();

        $dernieresEvaluations = Evaluation::with('employe', 'evaluateur')
            ->latest()->take(5)->get();

        $repartitionDepartements = Departement::withCount('employes')
            ->get()->map(fn($d) => [
                'nom' => $d->nom,
                'total' => $d->employes_count,
            ]);

        $engagementsMois = Employe::whereMonth('date_embauche', now()->month)
            ->whereYear('date_embauche', now()->year)->count();

        return response()->json([
            'role' => 'admin',
            'total_employes' => $totalEmployes,
            'employes_actifs' => $actifs,
            'employes_conge' => $enConge,
            'employes_suspendus' => $suspendus,
            'employes_termines' => $termines,
            'conges_en_attente' => $congesEnAttente,
            'bulletins_mois' => $bulletinsMois,
            'evaluations_mois' => $evaluationsMois,
            'engagements_mois' => $engagementsMois,
            'repartition_departements' => $repartitionDepartements,
            'derniers_conges' => $derniersConges,
            'dernieres_evaluations' => $dernieresEvaluations,
            'total_predictions' => PredictionIA::count(),
            'turnover_moyen' => null,
            'performance_moyenne' => null,
            'employes_risque_eleve' => null,
            'predictions_recentes' => PredictionIA::with('employe')
                ->latest()->take(5)->get(),
        ]);
    }
}
