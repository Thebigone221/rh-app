<?php

namespace App\Services;

use App\Models\CongeBalance;
use App\Models\Employe;

class CongeBalanceService
{
    const JOURS_PAR_MOIS = 2;
    const MAX_EXCEPTIONNEL = 10;
    const SEUIL_SENIORITE_10 = 10;
    const SEUIL_SENIORITE_15 = 15;
    const SEUIL_SENIORITE_20 = 20;
    const SEUIL_SENIORITE_25 = 25;

    public function getOrCreate(Employe $employe): CongeBalance
    {
        $balance = CongeBalance::firstOrNew(['employe_id' => $employe->id]);

        if (!$balance->exists) {
            $annee = now()->year;
            $balance->fill([
                'annee_courante' => $annee,
                'dernier_acquis' => $employe->date_embauche?->copy()->subMonth(),
                'enfant_a_charge' => 0,
            ]);
            $this->recalculer($balance, $employe);
        }

        return $balance;
    }

    public function acquerirMensuel(): int
    {
        $count = 0;
        $now = now()->startOfMonth();

        Employe::where('statut', '!=', 'termine')->chunk(50, function ($employes) use ($now, &$count) {
            foreach ($employes as $employe) {
                $balance = $this->getOrCreate($employe);

                if ($balance->dernier_acquis && $balance->dernier_acquis->greaterThanOrEqualTo($now)) {
                    continue;
                }

                $bonus = $this->calculerBonusAnciennete($employe);

                $balance->jours_acquis_annuel += self::JOURS_PAR_MOIS;

                if ($bonus > 0) {
                    $balance->jours_acquis_annuel += $bonus;
                }

                $balance->dernier_acquis = $now;
                $balance->save();
                $count++;
            }
        });

        return $count;
    }

    public function initialiser(Employe $employe): CongeBalance
    {
        $balance = $this->getOrCreate($employe);
        $this->recalculer($balance, $employe);
        return $balance;
    }

    public function soldeAnnuel(Employe $employe): float
    {
        $balance = $this->getOrCreate($employe);
        return $balance->solde_annuel;
    }

    public function soldeExceptionnel(Employe $employe): float
    {
        $balance = $this->getOrCreate($employe);
        return $balance->solde_exceptionnel;
    }

    public function peutPrendre(Employe $employe, float $duree, string $type): array
    {
        if ($type === 'exceptionnel') {
            $solde = $this->soldeExceptionnel($employe);
            if ($duree > $solde) {
                return ['ok' => false, 'message' => "Solde exceptionnel insuffisant : $solde jour(s) restant(s) sur " . self::MAX_EXCEPTIONNEL . ' par an.'];
            }
            return ['ok' => true, 'message' => ''];
        }

        if ($type === 'annuel') {
            $solde = $this->soldeAnnuel($employe);
            if ($duree > $solde) {
                return ['ok' => false, 'message' => "Solde de congés annuel insuffisant : $solde jour(s) disponible(s)."];
            }
            return ['ok' => true, 'message' => ''];
        }

        // maladie, maternite, sans_solde — pas de vérification de solde
        return ['ok' => true, 'message' => ''];
    }

    public function consommer(Employe $employe, float $duree, string $type): void
    {
        $balance = $this->getOrCreate($employe);

        if ($type === 'exceptionnel') {
            $balance->jours_exceptionnels_pris += $duree;
        } elseif ($type === 'annuel') {
            $balance->jours_pris_annuel += $duree;
        }

        $balance->save();
    }

    public function restituer(Employe $employe, float $duree, string $type): void
    {
        $balance = $this->getOrCreate($employe);

        if ($type === 'exceptionnel') {
            $balance->jours_exceptionnels_pris = max(0, $balance->jours_exceptionnels_pris - $duree);
        } elseif ($type === 'annuel') {
            $balance->jours_pris_annuel = max(0, $balance->jours_pris_annuel - $duree);
        }

        $balance->save();
    }

    private function recalculer(CongeBalance $balance, Employe $employe): void
    {
        $now = now();
        $annee = $now->year;
        $embauche = $employe->date_embauche;

        if (!$embauche) {
            $balance->jours_acquis_annuel = 0;
            $balance->jours_pris_annuel = 0;
            $balance->annee_courante = $annee;
            $balance->save();
            return;
        }

        $moisTravailles = $embauche->diffInMonths($now);
        $moisDansAnnee = min($moisTravailles % 12 ?: 12, 12);
        if ($embauche->year === $annee) {
            $moisDansAnnee = $embauche->diffInMonths($now) ?: 1;
        } else {
            $moisDansAnnee = $now->month;
        }

        $acquis = $moisDansAnnee * self::JOURS_PAR_MOIS;
        $acquis += $this->calculerBonusAnciennete($employe);

        $balance->jours_acquis_annuel = $acquis;
        $balance->annee_courante = $annee;
        $balance->dernier_acquis = $now->startOfMonth();

        $congesApprouves = $employe->conges()
            ->where('statut', 'approuve')
            ->whereYear('date_debut', $annee)
            ->where('type', 'annuel')
            ->sum('duree');

        $balance->jours_pris_annuel = $congesApprouves;

        $exceptionnelPris = $employe->conges()
            ->where('statut', 'approuve')
            ->whereYear('date_debut', $annee)
            ->where('type', 'exceptionnel')
            ->sum('duree');

        $balance->jours_exceptionnels_pris = $exceptionnelPris;

        $balance->save();
    }

    public function calculerBonusAnciennete(Employe $employe): int
    {
        $annees = $employe->date_embauche?->diffInYears(now()) ?? 0;

        return match (true) {
            $annees >= 25 => 7,
            $annees >= 20 => 3,
            $annees >= 15 => 2,
            $annees >= 10 => 1,
            default => 0,
        };
    }

    public function calculerBonusEnfants(Employe $employe, CongeBalance $balance): int
    {
        if ($employe->sexe !== 'F') return 0;
        return $balance->enfant_a_charge;
    }
}
