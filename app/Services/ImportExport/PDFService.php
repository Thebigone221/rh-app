<?php

namespace App\Services\ImportExport;

use App\Models\BulletinPaie;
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

    protected array $typeLabels = [
        'contrat-travail' => 'Contrat de Travail',
        'attestation-travail' => 'Attestation de Travail',
        'certificat-emploi' => "Certificat d'Emploi",
        'lettre-embauche' => "Lettre d'Embauche",
        'lettre-fin-contrat' => 'Lettre de Fin de Contrat',
        'lettre-avertissement' => "Lettre d'Avertissement",
        'lettre-promotion' => 'Lettre de Promotion',
        'lettre-mutation' => 'Lettre de Mutation',
        'lettre-disciplinaire' => 'Lettre Disciplinaire',
    ];

    public function generateBulletinPaie(BulletinPaie $bulletin): string
    {
        $pdf = Pdf::loadView('pdfs.bulletin-paie', [
            'bulletin' => $bulletin->load('employe.departement'),
        ]);
        return $pdf->output();
    }

    public function getTypeLabels(): array
    {
        return $this->typeLabels;
    }

    public function generateDocument(Employe $employe, string $type, array $data = []): string
    {
        $view = "pdfs.documents.{$type}";
        $pdf = Pdf::loadView($view, [
            'employe' => $employe->load('departement'),
            'data' => $data,
            'type_label' => $this->typeLabels[$type] ?? $type,
            'date' => now()->format('d/m/Y'),
        ]);
        return $pdf->output();
    }
}
