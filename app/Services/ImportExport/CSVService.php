<?php

namespace App\Services\ImportExport;

use App\Models\Departement;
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
        $csv->insertOne([
            'Matricule', 'Nom', 'Prénom', 'Email', 'Téléphone',
            'Poste', 'Département', 'Statut', 'Date Embauché',
            'Type Contrat', 'Salaire', 'Sexe', 'Date Naissance',
            'Nationalité', 'Adresse', 'Ville', 'Pays',
            'Lieu Naissance',
        ]);

        $query->chunk(100, function (Collection $employes) use ($csv) {
            foreach ($employes as $e) {
                $csv->insertOne([
                    $e->matricule, $e->nom, $e->prenom, $e->email, $e->telephone,
                    $e->poste, $e->departement?->nom, $e->statut,
                    $e->date_embauche?->format('d/m/Y'), $e->type_contrat, $e->salaire_base,
                    $e->sexe, $e->date_naissance?->format('d/m/Y'),
                    $e->nationalite, $e->adresse, $e->ville, $e->pays,
                    $e->lieu_naissance,
                ]);
            }
        });

        return $csv->toString();
    }

    public function generateTemplate(): string
    {
        $csv = Writer::createFromString('');
        $csv->insertOne([
            'Matricule', 'Nom', 'Prénom', 'Email', 'Téléphone',
            'Poste', 'Département', 'Statut', 'Date Embauché',
            'Type Contrat', 'Salaire', 'Sexe', 'Date Naissance',
            'Nationalité', 'Adresse', 'Ville', 'Pays',
            'Lieu Naissance',
        ]);
        $csv->insertOne([
            'EMP001', 'Diop', 'Moussa', 'moussa.diop@sonatel.sn', '77 123 45 67',
            'Développeur', 'Informatique', 'actif', '01/01/2023',
            'CDI', '500000', 'M', '15/06/1990',
            'Sénégalaise', 'Dakar', 'Dakar', 'Sénégal',
            'Dakar',
        ]);

        return $csv->toString();
    }

    public function importEmployes(string $filePath): array
    {
        $csv = Reader::createFromPath($filePath, 'r');
        $csv->setHeaderOffset(0);

        $imported = 0;
        $updated = 0;
        $errors = [];
        $departements = Departement::pluck('id', 'nom')->toArray();
        $rowNum = 0;

        foreach ($csv->getRecords() as $row) {
            $rowNum++;
            $matricule = trim($row['Matricule'] ?? '');

            if (empty($matricule)) {
                $errors[] = "Ligne $rowNum : Matricule obligatoire";
                continue;
            }

            try {
                $data = [
                    'nom' => trim($row['Nom'] ?? ''),
                    'prenom' => trim($row['Prénom'] ?? ''),
                    'email' => trim($row['Email'] ?? ''),
                    'telephone' => trim($row['Téléphone'] ?? ''),
                    'poste' => trim($row['Poste'] ?? ''),
                    'statut' => $this->normalizeStatut($row['Statut'] ?? 'actif'),
                    'date_embauche' => $this->parseDate($row['Date Embauché'] ?? null) ?? now(),
                    'type_contrat' => $this->normalizeContrat($row['Type Contrat'] ?? 'CDI'),
                    'salaire_base' => floatval($row['Salaire'] ?? 0),
                    'sexe' => $this->normalizeSexe($row['Sexe'] ?? null),
                    'date_naissance' => $this->parseDate($row['Date Naissance'] ?? null),
                    'nationalite' => trim($row['Nationalité'] ?? ''),
                    'adresse' => trim($row['Adresse'] ?? ''),
                    'ville' => trim($row['Ville'] ?? ''),
                    'pays' => trim($row['Pays'] ?? ''),
                    'lieu_naissance' => trim($row['Lieu Naissance'] ?? ''),
                ];

                $departementNom = trim($row['Département'] ?? '');
                if (!empty($departementNom) && isset($departements[$departementNom])) {
                    $data['departement_id'] = $departements[$departementNom];
                }

                $data = array_filter($data, fn($v) => $v !== '' && $v !== null);

                $existing = Employe::where('matricule', $matricule)->first();
                if ($existing) {
                    $existing->update($data);
                    $updated++;
                } else {
                    $data['matricule'] = $matricule;
                    Employe::create($data);
                    $imported++;
                }
            } catch (\Exception $e) {
                $errors[] = "Ligne $rowNum ({$matricule}) : {$e->getMessage()}";
            }
        }

        return [
            'imported' => $imported,
            'updated' => $updated,
            'errors' => $errors,
            'total' => $imported + $updated,
        ];
    }

    private function normalizeStatut(string $statut): string
    {
        $map = ['actif' => 'actif', 'inactif' => 'inactif', 'conge' => 'conge', 'suspendu' => 'suspendu', 'termine' => 'termine', 'terminé' => 'termine'];
        return $map[mb_strtolower(trim($statut))] ?? 'actif';
    }

    private function normalizeContrat(string $contrat): string
    {
        $map = ['cdi' => 'CDI', 'cdd' => 'CDD', 'stage' => 'Stage', 'freelance' => 'Freelance', 'interim' => 'Freelance'];
        return $map[mb_strtolower(trim($contrat))] ?? 'CDI';
    }

    private function normalizeSexe(?string $sexe): ?string
    {
        $sexe = trim($sexe ?? '');
        if (empty($sexe)) return null;
        $map = ['m' => 'M', 'masculin' => 'M', 'homme' => 'M', 'f' => 'F', 'feminin' => 'F', 'femme' => 'F'];
        return $map[mb_strtolower($sexe)] ?? $sexe;
    }

    private function parseDate(?string $date): ?string
    {
        if (empty($date)) return null;
        $date = trim($date);

        $formats = ['d/m/Y', 'Y-m-d', 'Y/m/d', 'd-m-Y', 'd.m.Y'];
        foreach ($formats as $format) {
            $parsed = \DateTime::createFromFormat($format, $date);
            if ($parsed) return $parsed->format('Y-m-d');
        }

        try {
            return \Carbon\Carbon::parse($date)->format('Y-m-d');
        } catch (\Exception) {
            return null;
        }
    }
}
