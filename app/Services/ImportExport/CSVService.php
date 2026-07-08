<?php

namespace App\Services\ImportExport;

use App\Models\Employe;
use Illuminate\Support\Collection;
use League\Csv\Reader;
use League\Csv\Writer;

class CSVService
{
    public function exportEmployes(array $filters = []): string
    {
        $query = Employe::with('departement');
        if (!empty($filters['statut'])) $query->where('statut', $filters['statut']);
        if (!empty($filters['departement_id'])) $query->where('departement_id', $filters['departement_id']);

        $csv = Writer::createFromString('');
        $csv->insertOne(['Matricule', 'Nom', 'Prénom', 'Email', 'Téléphone', 'Poste', 'Département', 'Statut', 'Date Embauché', 'Type Contrat', 'Salaire']);

        $query->chunk(100, function (Collection $employes) use ($csv) {
            foreach ($employes as $e) {
                $csv->insertOne([
                    $e->matricule, $e->nom, $e->prenom, $e->email, $e->telephone,
                    $e->poste, $e->departement?->nom, $e->statut,
                    $e->date_embauche?->format('d/m/Y'), $e->type_contrat, $e->salaire_base,
                ]);
            }
        });

        return $csv->toString();
    }

    public function importEmployes(string $filePath): array
    {
        $csv = Reader::createFromPath($filePath, 'r');
        $csv->setHeaderOffset(0);
        $imported = 0;
        $errors = [];

        foreach ($csv->getRecords() as $row) {
            try {
                Employe::updateOrCreate(
                    ['matricule' => $row['Matricule']],
                    [
                        'nom' => $row['Nom'],
                        'prenom' => $row['Prénom'],
                        'email' => $row['Email'],
                        'telephone' => $row['Téléphone'] ?? null,
                        'poste' => $row['Poste'],
                        'statut' => $row['Statut'] ?? 'actif',
                        'date_embauche' => $row['Date Embauché'] ?? now(),
                        'type_contrat' => $row['Type Contrat'] ?? 'CDI',
                        'salaire_base' => $row['Salaire'] ?? 0,
                    ]
                );
                $imported++;
            } catch (\Exception $e) {
                $errors[] = "Ligne {$imported}: {$e->getMessage()}";
            }
        }

        return ['imported' => $imported, 'errors' => $errors];
    }
}
