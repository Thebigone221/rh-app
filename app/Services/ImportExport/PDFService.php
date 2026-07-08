<?php

namespace App\Services\ImportExport;

use App\Models\Employe;
use Barryvdh\DomPDF\Facade\Pdf;

class PDFService
{
    public function generateFicheEmploye(Employe $employe): string
    {
        $pdf = Pdf::loadView('pdfs.fiche-employe', [
            'employe' => $employe->load('departement', 'contrats', 'evaluations'),
        ]);
        return $pdf->output();
    }

    public function generateListeEmployes(array $filters = []): string
    {
        $query = Employe::with('departement');
        if (!empty($filters['statut'])) $query->where('statut', $filters['statut']);
        if (!empty($filters['departement_id'])) $query->where('departement_id', $filters['departement_id']);

        $pdf = Pdf::loadView('pdfs.liste-employes', [
            'employes' => $query->get(),
            'date_generation' => now()->format('d/m/Y H:i'),
        ]);
        return $pdf->output();
    }
}
