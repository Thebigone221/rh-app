<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Conge;
use App\Models\Employe;
use App\Models\Evaluation;
use App\Models\PredictionIA;
use App\Services\ImportExport\CSVService;
use App\Services\ImportExport\PDFService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RapportController extends Controller
{
    public function employes(Request $request): JsonResponse
    {
        $stats = [
            'total' => Employe::count(),
            'par_statut' => Employe::selectRaw('statut, count(*) as total')
                ->groupBy('statut')->get(),
            'par_departement' => Employe::selectRaw('departement_id, count(*) as total')
                ->groupBy('departement_id')->with('departement:id,nom')->get(),
            'par_type_contrat' => Employe::selectRaw('type_contrat, count(*) as total')
                ->groupBy('type_contrat')->get(),
            'par_sexe' => Employe::selectRaw('sexe, count(*) as total')
                ->groupBy('sexe')->get(),
        ];

        return response()->json($stats);
    }

    public function performance(Request $request): JsonResponse
    {
        $stats = [
            'moyenne_generale' => Evaluation::avg('score'),
            'meilleures_performances' => Employe::whereNotNull('score_performance')
                ->orderByDesc('score_performance')->take(10)
                ->get(['id', 'nom', 'prenom', 'poste', 'score_performance']),
            'evaluations_recentes' => Evaluation::with('employe', 'evaluateur')
                ->latest()->take(20)->get(),
        ];

        return response()->json($stats);
    }

    public function turnover(Request $request): JsonResponse
    {
        $stats = [
            'predictions_turnover' => PredictionIA::where('type_prediction', 'turnover')
                ->with('employe')->latest()->take(20)->get(),
            'risque_moyen' => PredictionIA::where('type_prediction', 'turnover')
                ->avg('valeur'),
            'employes_avec_risque' => Employe::whereNotNull('score_turnover')
                ->where('score_turnover', '>', 0.5)
                ->orderByDesc('score_turnover')->get(),
        ];

        return response()->json($stats);
    }

    public function conges(Request $request): JsonResponse
    {
        $stats = [
            'total_demandes' => Conge::count(),
            'par_type' => Conge::selectRaw('type, count(*) as total')
                ->groupBy('type')->get(),
            'par_statut' => Conge::selectRaw('statut, count(*) as total')
                ->groupBy('statut')->get(),
            'conges_en_attente' => Conge::where('statut', 'en_attente')
                ->with('employe')->get(),
            'moyenne_jours_par_employe' => Conge::selectRaw('employe_id, avg(duree) as moyenne')
                ->groupBy('employe_id')->get(),
        ];

        return response()->json($stats);
    }

    public function exportEmployesCSV(Request $request)
    {
        $service = new CSVService();
        $csv = $service->exportEmployes($request->only(['statut', 'departement_id']));

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="employes.csv"',
        ]);
    }

    public function importEmployesCSV(Request $request): JsonResponse
    {
        $request->validate(['file' => 'required|file|mimes:csv,txt,xlsx|max:10240']);

        $service = new CSVService();
        $result = $service->importEmployes($request->file('file')->path());

        return response()->json($result);
    }

    public function downloadImportTemplate(Request $request)
    {
        $service = new CSVService();
        $csv = $service->generateTemplate();

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="import-employes-template.csv"',
        ]);
    }

    public function exportFicheEmployePDF(Employe $employe)
    {
        $service = new PDFService();
        $pdf = $service->generateFicheEmploye($employe);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="fiche-' . $employe->matricule . '.pdf"',
        ]);
    }

    public function exportListeEmployesPDF(Request $request)
    {
        $service = new PDFService();
        $pdf = $service->generateListeEmployes($request->only(['statut', 'departement_id']));

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="liste-employes.pdf"',
        ]);
    }
}
