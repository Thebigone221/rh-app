<?php

namespace App\Services\IAService;

use App\Models\BulletinPaie;
use App\Models\Conge;
use App\Models\Contrat;
use App\Models\Departement;
use App\Models\Employe;
use App\Models\Evaluation;
use App\Models\Offboarding;
use App\Models\OffreRecrutement;
use App\Models\Onboarding;
use App\Models\PredictionIA;
use App\Models\User;
use App\Notifications\BulletinDisponible;
use App\Notifications\CongeApprouve;
use App\Notifications\CongeRefuse;
use App\Notifications\EmployeInvite;
use App\Notifications\EvaluationAFaire;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AIAssistantService
{
    public function handle(string $message): array
    {
        $message = trim(mb_strtolower($message));

        // --- BULLETINS ---
        if (preg_match('/gén[èe]re.*(tous les|tous|les).*bulletins?/u', $message) ||
            preg_match('/bulletins?.*(mois?|en cours|tous|l[ée]s)/u', $message) ||
            preg_match('/cr[ée]e.*bulletins?/u', $message) ||
            preg_match('/fait.*bulletins?/u', $message)) {
            return $this->generateAllBulletins();
        }
        if (preg_match('/bulletins?.*(employ[ée]|collaborateur|nom)/u', $message) ||
            preg_match('/(affiche|voir|cherche).*bulletins?/u', $message)) {
            return $this->bulletinsEmploye($message);
        }
        if (preg_match('/stats?.*bulletins?|bulletins?.*stats?/u', $message)) {
            return $this->bulletinsStats();
        }

        // --- EMPLOYÉS ---
        if (preg_match('/(combien|stats?|statistiques).*employ[ée]s?/u', $message) ||
            preg_match('/(effectif|total|nombre).*(employ[ée]|actif|personnel)/u', $message)) {
            return $this->statsEmployes();
        }
        if (preg_match('/(ajoute|cr[ée]e|nouveau).*employ[ée]/u', $message) ||
            preg_match('/employ[ée].*nouveau/u', $message)) {
            return $this->createEmployee($message);
        }
        if (preg_match('/(cherche|trouve|recherche).*employ[ée]/u', $message) ||
            preg_match('/employ[ée].*(matricule|nom)/u', $message)) {
            return $this->searchEmployee($message);
        }
        if (preg_match('/employ[ée]s?.*(d[ée]partement|service)/u', $message)) {
            return $this->employeesByDepartement($message);
        }
        if (preg_match('/(actif|suspendu|conge|statut).*employ[ée]/u', $message) ||
            preg_match('/change.*statut.*employ[ée]/u', $message)) {
            return $this->updateEmployeeStatus($message);
        }
        if (preg_match('/employ[ée]s?.*(fin|expir[ée]|contrat)/u', $message) ||
            preg_match('/contrat.*(fin|expire)/u', $message)) {
            return $this->contratsExpirant();
        }

        // --- CONGÉS ---
        if (preg_match('/cong[ée]s?.*(attente|en cours|approuve)/u', $message) ||
            preg_match('/(liste|affiche).*cong[ée]/u', $message)) {
            return $this->listeConges();
        }
        if (preg_match('/(approuve|valide|accepte).*cong[ée]/u', $message)) {
            return $this->approveLeave($message);
        }
        if (preg_match('/(refuse|rejette|annule).*cong[ée]/u', $message)) {
            return $this->rejectLeave($message);
        }
        if (preg_match('/(solde|balance|reste).*cong[ée]/u', $message)) {
            return $this->leaveBalance($message);
        }
        if (preg_match('/absent.*(mois|aujourd|p[éri]ode)/u', $message)) {
            return $this->statsAbsences();
        }

        // --- ÉVALUATIONS ---
        if (preg_match('/[ée]valuation.*(mois|r[ée]cente|en cours)/u', $message) ||
            preg_match('/(liste|affiche).*[ée]valuation/u', $message)) {
            return $this->listeEvaluations();
        }
        if (preg_match('/cr[ée]e.*[ée]valuation|note.*employ[ée]/u', $message)) {
            return $this->createEvaluation($message);
        }
        if (preg_match('/moyenne.*[ée]valuation|[ée]valuation.*moyenne/u', $message)) {
            return $this->moyenneEvaluations();
        }

        // --- CONTRATS ---
        if (preg_match('/contrats?.*(cdi|cdd|en cours|actif)/u', $message) ||
            preg_match('/(liste|affiche).*contrats?/u', $message)) {
            return $this->listeContrats();
        }
        if (preg_match('/cr[ée]e.*contrat/u', $message)) {
            return $this->createContract($message);
        }

        // --- RECRUTEMENT ---
        if (preg_match('/(recrutement|offres?|postes?.*ouverts)/u', $message) &&
            !preg_match('/candidat/u', $message)) {
            return $this->statsRecrutement();
        }
        if (preg_match('/cr[ée]e.*offre|publie.*poste/u', $message)) {
            return $this->createOffre($message);
        }
        if (preg_match('/candidats?.*(offre|poste)/u', $message) ||
            preg_match('/(liste|affiche).*candidats?/u', $message)) {
            return $this->listeCandidats($message);
        }

        // --- ONBOARDING / OFFBOARDING ---
        if (preg_match('/(d[ée]part|d[ée]mission|offboarding).*(mois|planifi[ée]|en cours)/u', $message)) {
            return $this->listeOffboardings();
        }
        if (preg_match('/cr[ée]e.*(onboarding|offboarding|d[ée]part)/u', $message)) {
            return $this->createOnboardingOuOffboarding($message);
        }
        if (preg_match('/onboarding.*(en cours|[àa] faire)/u', $message)) {
            return $this->listeOnboardings();
        }

        // --- DÉPARTEMENTS ---
        if (preg_match('/d[ée]partement.*(employ[ée]|r[ée]partition|effectif)/u', $message)) {
            return $this->repartitionDepartements();
        }
        if (preg_match('/cr[ée]e.*d[ée]partement/u', $message)) {
            return $this->createDepartement($message);
        }

        // --- PRÉDICTIONS IA ---
        if (preg_match('/pr[ée]dictions?.*r[ée]centes?/u', $message)) {
            return $this->predictionsRecentes();
        }
        if (preg_match('/turnover|rotation|roulement/u', $message)) {
            return $this->statsTurnover();
        }
        if (preg_match('/risque.*(d[ée]part|turnover|quitter)/u', $message)) {
            return $this->employesRisque();
        }

        // --- INVITATION ---
        if (preg_match('/invite.*employ[ée]|cr[ée]e.*compte|envoie.*invitation/u', $message)) {
            return $this->inviteEmploye($message);
        }

        // --- DOCUMENTS ---
        if (preg_match('/(gén[èe]re|produis|fait).*(attestation|certificat|document)/u', $message)) {
            return $this->generateDocument($message);
        }

        // --- STATS GÉNÉRALES / DASHBOARD ---
        if (preg_match('/dashboard|tableau.*bord|vue.*ensemble/u', $message)) {
            return $this->dashboardComplet();
        }
        if (preg_match('/compar[eé].*(mois|p[ée]riode|ann[ée]e)/u', $message)) {
            return $this->comparaisonPeriodes();
        }

        // --- SALUTATIONS ---
        if (preg_match('/^(salut|bonjour|bonsoir|coucou|hello|hi|hey|yoo)\b/u', $message)) {
            return $this->salutation();
        }
        if (preg_match('/^(cc|slt|bjr|bsr)\b/u', $message)) {
            return $this->salutation();
        }

        // --- TOPIQUES SIMPLES (action directe, pas de suggestion) ---
        if (preg_match('/^cong[ée]s?$/u', $message) ||
            preg_match('/^les? cong[ée]s?$/u', $message)) {
            return $this->listeConges();
        }
        if (preg_match('/^bulletins?$/u', $message) ||
            preg_match('/^les? bulletins?$/u', $message)) {
            return $this->bulletinsStats();
        }
        if (preg_match('/^employ[ée]s?$/u', $message) ||
            preg_match('/^les? employ[ée]s?$/u', $message)) {
            return $this->statsEmployes();
        }
        if (preg_match('/^contrats?$/u', $message) ||
            preg_match('/^les? contrats?$/u', $message)) {
            return $this->listeContrats();
        }
        if (preg_match('/^[ée]valuations?$/u', $message) ||
            preg_match('/^les? [ée]valuations?$/u', $message)) {
            return $this->listeEvaluations();
        }
        if (preg_match('/^d[ée]partements?$/u', $message) ||
            preg_match('/^les? d[ée]partements?$/u', $message)) {
            return $this->repartitionDepartements();
        }

        // --- AIDE ---
        if (preg_match('/^(aide|help|commandes|que pouvez|tu peux|capacit[ée])/u', $message)) {
            return $this->aide();
        }

        // --- FALLBACK INTELLIGENT ---
        return $this->fallbackIntelligent($message);
    }

    // ========== BULLETINS ==========

    private function generateAllBulletins(): array
    {
        $employes = Employe::where('statut', 'actif')->get();
        if ($employes->isEmpty()) {
            return $this->response('Aucun employé actif trouvé pour générer des bulletins.', 'bulletins');
        }

        $mois = now()->month;
        $annee = now()->year;
        $created = 0;
        $dejaExistant = 0;
        $erreurs = [];

        foreach ($employes as $employe) {
            $existe = BulletinPaie::where('employe_id', $employe->id)
                ->where('mois', $mois)->where('annee', $annee)->exists();
            if ($existe) { $dejaExistant++; continue; }

            try {
                DB::beginTransaction();
                $primes = $employe->salaire_base
                    ? [['libelle' => 'Prime ancienneté', 'montant' => round($employe->salaire_base * 0.05)]]
                    : [];
                $brut = ($employe->salaire_base ?? 0) + array_sum(array_column($primes, 'montant'));
                $deductions = [
                    ['libelle' => 'IRPP', 'montant' => round($brut * 0.07)],
                    ['libelle' => 'IPRES', 'montant' => round($brut * 0.04)],
                ];
                $net = $brut - array_sum(array_column($deductions, 'montant'));

                BulletinPaie::create([
                    'employe_id' => $employe->id,
                    'mois' => $mois, 'annee' => $annee,
                    'salaire_base' => $employe->salaire_base ?? 0,
                    'primes' => $primes, 'deductions' => $deductions,
                    'net_a_payer' => max($net, 0),
                    'statut' => 'genere', 'date_generation' => now(),
                ]);
                if ($employe->user) {
                    $employe->user->notify(new BulletinDisponible($employe->bulletins()->latest()->first()));
                }
                DB::commit();
                $created++;
            } catch (\Exception $e) {
                DB::rollBack();
                $erreurs[] = "{$employe->prenom} {$employe->nom}";
            }
        }

        $msg = "**Rapport de génération**\n\nMois : " . now()->translatedFormat('F Y') . "\n";
        $msg .= "• Créés : **{$created}**\n• Déjà existants : **{$dejaExistant}**\n• Actifs : **{$employes->count()}**\n\n";
        if ($created > 0) $msg .= "✅ Bulletins générés et notifications envoyées.\n";
        if ($dejaExistant > 0 && $created === 0) $msg .= "ℹ️ Tous les bulletins existent déjà.\n";
        if ($erreurs) $msg .= "\n⚠️ Erreurs : " . implode(', ', $erreurs);

        return $this->response($msg, 'bulletins', ['created' => $created, 'total' => $employes->count()]);
    }

    private function bulletinsEmploye(string $message): array
    {
        if (preg_match('/(\d+)/u', $message, $m)) {
            $bulletins = BulletinPaie::with('employe')->where('employe_id', $m[1])->latest()->take(5)->get();
        } else {
            $bulletins = BulletinPaie::with('employe')->latest()->take(10)->get();
        }
        if ($bulletins->isEmpty()) {
            return $this->response('Aucun bulletin trouvé.', 'bulletins');
        }
        $msg = "**Bulletins de paie**\n\n";
        foreach ($bulletins as $b) {
            $nom = $b->employe ? "{$b->employe->prenom} {$b->employe->nom}" : 'N/A';
            $msg .= "• **{$nom}** — {$b->mois}/{$b->annee} — Net : " . number_format($b->net_a_payer, 0, ',', ' ') . " FCFA\n";
        }
        return $this->response($msg, 'bulletins', ['bulletins' => $bulletins]);
    }

    private function bulletinsStats(): array
    {
        $total = BulletinPaie::count();
        $mois = BulletinPaie::where('mois', now()->month)->where('annee', now()->year)->count();
        $totalNet = BulletinPaie::sum('net_a_payer');
        $msg = "**Statistiques des bulletins**\n\n"
            . "• Total émis : **{$total}**\n• Ce mois : **{$mois}**\n"
            . "• Total net versé : **" . number_format($totalNet, 0, ',', ' ') . " FCFA**";
        return $this->response($msg, 'bulletins');
    }

    // ========== EMPLOYÉS ==========

    private function statsEmployes(): array
    {
        $total = Employe::count();
        $actifs = Employe::where('statut', 'actif')->count();
        $enConge = Employe::where('statut', 'conge')->count();
        $suspendus = Employe::where('statut', 'suspendu')->count();
        $moyen = round(Employe::whereNotNull('salaire_base')->avg('salaire_base') ?? 0, 0);
        $departements = Departement::count();

        $msg = "**Effectif RH**\n\n"
            . "• Total : **{$total}** employés\n• Actifs : **{$actifs}**\n"
            . "• En congé : **{$enConge}**\n• Suspendus : **{$suspendus}**\n"
            . "• Départements : **{$departements}**\n\n"
            . "💰 Salaire moyen : **" . number_format($moyen, 0, ',', ' ') . " FCFA**";

        return $this->response($msg, 'stats', [
            'total' => $total, 'actifs' => $actifs, 'conge' => $enConge, 'suspendus' => $suspendus,
        ]);
    }

    private function createEmployee(string $message): array
    {
        $data = [
            'matricule' => 'EMP' . str_pad((Employe::max('id') ?? 0) + 1, 4, '0', STR_PAD_LEFT),
            'nom' => 'Nouvel', 'prenom' => 'Employé',
            'email' => 'nouvel@sonatel.sn',
            'poste' => 'Employé', 'date_embauche' => now()->format('Y-m-d'),
            'statut' => 'actif', 'salaire_base' => 300000,
            'type_contrat' => 'CDD',
        ];

        if (preg_match('/nom\s*["\']?([^"\'\,]+)/u', $message, $m)) $data['nom'] = trim($m[1]);
        if (preg_match('/pr[ée]nom\s*["\']?([^"\'\,]+)/u', $message, $m)) $data['prenom'] = trim($m[1]);
        if (preg_match('/email\s*["\']?([^"\'\,\s]+@[^"\'\,\s]+)/u', $message, $m)) $data['email'] = trim($m[1]);
        if (preg_match('/poste\s*["\']?([^"\'\,]+)/u', $message, $m)) $data['poste'] = trim($m[1]);
        if (preg_match('/salaire\s*(\d+)/u', $message, $m)) $data['salaire_base'] = (int)$m[1];

        $employe = Employe::create($data);
        return $this->response(
            "✅ **Employé créé**\n\n• Matricule : **{$employe->matricule}**\n• Nom : **{$employe->prenom} {$employe->nom}**\n• Poste : **{$employe->poste}**\n• Email : {$employe->email}\n• Salaire : " . number_format($employe->salaire_base, 0, ',', ' ') . " FCFA",
            'employes', ['employe' => $employe]
        );
    }

    private function searchEmployee(string $message): array
    {
        $query = Employe::with('departement');
        if (preg_match('/matricule\s*["\']?([A-Za-z0-9]+)/u', $message, $m)) {
            $query->where('matricule', 'LIKE', "%{$m[1]}%");
        } elseif (preg_match('/nom\s*["\']?([^"\'\,]+)/u', $message, $m)) {
            $query->where(function($q) use ($m) {
                $q->where('nom', 'LIKE', "%{$m[1]}%")->orWhere('prenom', 'LIKE', "%{$m[1]}%");
            });
        } else {
            $query->latest()->take(10);
        }
        $employes = $query->get();
        if ($employes->isEmpty()) return $this->response('Aucun employé trouvé.', 'employes');

        $msg = "**Résultats de recherche**\n\n";
        foreach ($employes as $e) {
            $dep = $e->departement ? $e->departement->nom : '-';
            $msg .= "• **{$e->matricule}** — {$e->prenom} {$e->nom} ({$e->poste}) — {$dep}\n";
        }
        return $this->response($msg, 'employes', ['employes' => $employes]);
    }

    private function employeesByDepartement(string $message): array
    {
        $departements = Departement::withCount('employes')->get();
        if ($departements->isEmpty()) return $this->response('Aucun département.', 'employes');

        $msg = "**Employés par département**\n\n";
        foreach ($departements as $d) {
            $msg .= "• **{$d->nom}** : {$d->employes_count} employé(s)\n";
        }
        return $this->response($msg, 'employes');
    }

    private function updateEmployeeStatus(string $message): array
    {
        if (!preg_match('/(actif|suspendu|conge)/u', $message, $s)) {
            return $this->response('Quel statut ? Actif, suspendu ou congé.', 'employes');
        }
        $statut = $s[1] === 'suspendu' ? 'suspendu' : ($s[1] === 'conge' ? 'conge' : 'actif');

        if (preg_match('/(\d+)/u', $message, $m)) {
            $employe = Employe::find($m[1]);
            if (!$employe) return $this->response('Employé introuvable.', 'employes');
            $employe->update(['statut' => $statut]);
            return $this->response("✅ **{$employe->prenom} {$employe->nom}** passe en statut **{$statut}**.", 'employes');
        }
        return $this->response("Pour changer le statut, précisez l'ID de l'employé.", 'employes');
    }

    // ========== CONGÉS ==========

    private function listeConges(): array
    {
        $conges = Conge::with('employe')->whereIn('statut', ['en_attente', 'approuve'])->latest()->take(10)->get();
        if ($conges->isEmpty()) return $this->response('Aucun congé en attente ou approuvé.', 'conges');

        $enAttente = $conges->where('statut', 'en_attente')->count();
        $approuves = $conges->where('statut', 'approuve')->count();
        $msg = "**Congés**\n\nEn attente : {$enAttente} | Approuvés : {$approuves}\n\n";
        foreach ($conges as $c) {
            $nom = $c->employe ? "{$c->employe->prenom} {$c->employe->nom}" : 'N/A';
            $msg .= "• #{$c->id} **{$nom}** — {$c->type} ({$c->duree}j) — *{$c->statut}*\n";
        }
        return $this->response($msg, 'conges', ['conges' => $conges]);
    }

    private function approveLeave(string $message): array
    {
        if (!preg_match('/(\d+)/u', $message, $m)) {
            return $this->response('Précisez l\'ID du congé. Ex: "Approuve le congé 5".', 'conges');
        }
        $conge = Conge::with('employe')->find($m[1]);
        if (!$conge) return $this->response('Congé introuvable.', 'conges');
        if ($conge->statut !== 'en_attente') return $this->response("Ce congé est déjà **{$conge->statut}**.", 'conges');

        $conge->update(['statut' => 'approuve', 'validateur_id' => auth()->id()]);
        $nom = $conge->employe ? "{$conge->employe->prenom} {$conge->employe->nom}" : 'N/A';
        if ($conge->employe?->user) {
            $conge->employe->user->notify(new CongeApprouve($conge));
        }
        return $this->response(
            "✅ **Congé #{$conge->id} approuvé**\n\n• {$nom}\n• {$conge->type} — {$conge->duree}j\n• Notification envoyée.",
            'conges', ['conge' => $conge]
        );
    }

    private function rejectLeave(string $message): array
    {
        if (!preg_match('/(\d+)/u', $message, $m)) {
            return $this->response('Précisez l\'ID du congé. Ex: "Refuse le congé 5".', 'conges');
        }
        $conge = Conge::with('employe')->find($m[1]);
        if (!$conge) return $this->response('Congé introuvable.', 'conges');
        if ($conge->statut !== 'en_attente') return $this->response("Ce congé est déjà **{$conge->statut}**.", 'conges');

        $motif = '';
        if (preg_match('/motif\s*["\']?([^"\'\.]+)/u', $message, $r)) $motif = trim($r[1]);
        $conge->update(['statut' => 'refuse', 'validateur_id' => auth()->id()]);
        $nom = $conge->employe ? "{$conge->employe->prenom} {$conge->employe->nom}" : 'N/A';
        if ($conge->employe?->user) {
            $conge->employe->user->notify(new CongeRefuse($conge, $motif));
        }
        $msg = "❌ **Congé #{$conge->id} refusé**\n\n• {$nom}\n• {$conge->type} — {$conge->duree}j";
        if ($motif) $msg .= "\n• Motif : {$motif}";
        return $this->response($msg, 'conges', ['conge' => $conge]);
    }

    private function leaveBalance(string $message): array
    {
        $employe = null;
        if (preg_match('/(\d+)/u', $message, $m)) {
            $employe = Employe::with('departement')->find($m[1]);
        }
        $employes = $employe ? collect([$employe]) : Employe::with('departement')->take(10)->get();

        $msg = "**Soldes de congés**\n\n";
        foreach ($employes as $e) {
            $solde = \App\Models\CongeBalance::where('employe_id', $e->id)->first();
            $jours = $solde ? $solde->solde_restant : 0;
            $msg .= "• **{$e->prenom} {$e->nom}** : {$jours} jour(s) restant(s)\n";
        }
        return $this->response($msg, 'conges');
    }

    private function statsAbsences(): array
    {
        $absences = Conge::with('employe')
            ->where('statut', 'approuve')
            ->whereMonth('date_debut', now()->month)
            ->whereYear('date_debut', now()->year)
            ->get();
        $totalJours = $absences->sum('duree');
        $msg = "**Absences du mois**\n\n• Congés approuvés : **{$absences->count()}**\n• Total jours : **{$totalJours}j**\n\n";
        foreach ($absences->take(10) as $a) {
            $nom = $a->employe ? "{$a->employe->prenom} {$a->employe->nom}" : 'N/A';
            $msg .= "• {$nom} — {$a->type} ({$a->duree}j)\n";
        }
        return $this->response($msg, 'conges');
    }

    // ========== ÉVALUATIONS ==========

    private function listeEvaluations(): array
    {
        $evaluations = Evaluation::with('employe')->latest()->take(10)->get();
        if ($evaluations->isEmpty()) return $this->response('Aucune évaluation trouvée.', 'evaluations');

        $msg = "**Dernières évaluations**\n\n";
        foreach ($evaluations as $e) {
            $nom = $e->employe ? "{$e->employe->prenom} {$e->employe->nom}" : 'N/A';
            $date = $e->date ? $e->date->format('d/m/Y') : '-';
            $msg .= "• **{$nom}** — Score : **{$e->score}/100** — {$date}\n";
        }
        return $this->response($msg, 'evaluations', ['evaluations' => $evaluations]);
    }

    private function createEvaluation(string $message): array
    {
        if (!preg_match('/(\d+)/u', $message, $m)) {
            return $this->response('Précisez l\'ID de l\'employé. Ex: "Note l\'employé 5 avec 85/100".', 'evaluations');
        }
        $employe = Employe::find($m[1]);
        if (!$employe) return $this->response('Employé introuvable.', 'evaluations');

        $score = 75;
        if (preg_match('/(\d+)\s*\/\s*100/u', $message, $s)) $score = min(100, max(0, (int)$s[1]));
        if (preg_match('/score\s*(\d+)/u', $message, $s)) $score = min(100, max(0, (int)$s[1]));

        $evaluation = Evaluation::create([
            'employe_id' => $employe->id,
            'evaluateur_id' => auth()->id(),
            'score' => $score,
            'date' => now(),
            'commentaires' => 'Évaluation via assistant RH',
        ]);
        $employe->update(['derniere_evaluation' => now(), 'score_performance' => $score]);

        return $this->response(
            "✅ **Évaluation créée**\n\n• {$employe->prenom} {$employe->nom}\n• Score : **{$score}/100**",
            'evaluations', ['evaluation' => $evaluation]
        );
    }

    private function moyenneEvaluations(): array
    {
        $moyenne = round(Evaluation::avg('score') ?? 0, 1);
        $total = Evaluation::count();
        $meilleur = Evaluation::with('employe')->orderByDesc('score')->first();
        $nomMeilleur = $meilleur?->employe ? "{$meilleur->employe->prenom} {$meilleur->employe->nom}" : '-';
        return $this->response(
            "**Moyenne des évaluations**\n\n• Score moyen : **{$moyenne}/100**\n• Évaluations : **{$total}**\n"
            . "• Meilleur : **{$nomMeilleur}** ({$meilleur?->score}/100)",
            'evaluations'
        );
    }

    // ========== CONTRATS ==========

    private function listeContrats(): array
    {
        $contrats = Contrat::with('employe')->latest()->take(10)->get();
        if ($contrats->isEmpty()) return $this->response('Aucun contrat trouvé.', 'contrats');

        $msg = "**Derniers contrats**\n\n";
        foreach ($contrats as $c) {
            $nom = $c->employe ? "{$c->employe->prenom} {$c->employe->nom}" : 'N/A';
            $debut = $c->date_debut ? $c->date_debut->format('d/m/Y') : '-';
            $fin = $c->date_fin ? $c->date_fin->format('d/m/Y') : 'Indéterminée';
            $msg .= "• **{$nom}** — {$c->type} ({$debut} → {$fin})\n";
        }
        return $this->response($msg, 'contrats', ['contrats' => $contrats]);
    }

    private function createContract(string $message): array
    {
        if (!preg_match('/(\d+)/u', $message, $m)) {
            return $this->response('Précisez l\'ID de l\'employé. Ex: "Créer un contrat CDI pour l\'employé 5".', 'contrats');
        }
        $employe = Employe::find($m[1]);
        if (!$employe) return $this->response('Employé introuvable.', 'contrats');

        $type = 'CDD';
        if (preg_match('/cdi/u', $message)) $type = 'CDI';
        elseif (preg_match('/cdd/u', $message)) $type = 'CDD';
        elseif (preg_match('/stage|stagiaire/u', $message)) $type = 'Stage';

        $salaire = $employe->salaire_base ?? 300000;
        if (preg_match('/salaire\s*(\d+)/u', $message, $s)) $salaire = (int)$s[1];

        $contrat = Contrat::create([
            'employe_id' => $employe->id,
            'type' => $type,
            'date_debut' => now(),
            'date_fin' => $type === 'CDI' ? null : now()->addYear(),
            'duree' => $type === 'CDI' ? null : 12,
            'salaire' => $salaire,
        ]);
        $employe->update(['type_contrat' => $type, 'salaire_base' => $salaire]);

        return $this->response(
            "✅ **Contrat {$type} créé**\n\n• {$employe->prenom} {$employe->nom}\n• Salaire : " . number_format($salaire, 0, ',', ' ') . " FCFA\n• Début : " . now()->format('d/m/Y'),
            'contrats', ['contrat' => $contrat]
        );
    }

    private function contratsExpirant(): array
    {
        $fin = now()->addMonths(3);
        $contrats = Contrat::with('employe')
            ->whereNotNull('date_fin')
            ->whereBetween('date_fin', [now(), $fin])
            ->get();

        if ($contrats->isEmpty()) return $this->response('Aucun contrat arrivant à expiration dans les 3 mois.', 'contrats');

        $msg = "**Contrats arrivant à expiration**\n\n";
        foreach ($contrats as $c) {
            $nom = $c->employe ? "{$c->employe->prenom} {$c->employe->nom}" : 'N/A';
            $msg .= "• **{$nom}** — {$c->type} jusqu'au {$c->date_fin->format('d/m/Y')}\n";
        }
        return $this->response($msg, 'contrats');
    }

    // ========== RECRUTEMENT ==========

    private function statsRecrutement(): array
    {
        $offres = OffreRecrutement::where('statut', 'publiee')->get();
        $totalCandidats = DB::table('candidats')->count();
        $msg = "**Recrutement**\n\n• Offres publiées : **{$offres->count()}**\n• Candidatures : **{$totalCandidats}**\n\n";
        if ($offres->isNotEmpty()) {
            $msg .= "Offres en cours :\n";
            foreach ($offres as $o) {
                $dep = $o->departement ? $o->departement->nom : '-';
                $msg .= "• **{$o->titre}** — {$dep}\n";
            }
        }
        return $this->response($msg, 'recrutement');
    }

    private function createOffre(string $message): array
    {
        $titre = 'Nouveau poste';
        if (preg_match('/titre\s*["\']?([^"\'\,]+)/u', $message, $m)) $titre = trim($m[1]);

        $offre = OffreRecrutement::create([
            'titre' => $titre,
            'description' => 'Description du poste à compléter.',
            'statut' => 'brouillon',
            'competences_requises' => [],
        ]);
        return $this->response(
            "✅ **Offre créée**\n\n• Titre : **{$offre->titre}**\n• Statut : Brouillon\n\n"
            . "Vous pouvez la modifier et la publier depuis l'interface Recrutement.",
            'recrutement', ['offre' => $offre]
        );
    }

    private function listeCandidats(string $message): array
    {
        $candidats = DB::table('candidats')
            ->join('offres_recrutement', 'candidats.offre_id', '=', 'offres_recrutement.id')
            ->select('candidats.*', 'offres_recrutement.titre as offre_titre')
            ->latest('candidats.created_at')
            ->take(20)->get();

        if ($candidats->isEmpty()) return $this->response('Aucun candidat.', 'recrutement');
        $msg = "**Candidatures**\n\n";
        foreach ($candidats as $c) {
            $msg .= "• **{$c->nom}** ({$c->email}) — {$c->offre_titre} — *{$c->statut}*\n";
        }
        return $this->response($msg, 'recrutement');
    }

    // ========== ONBOARDING / OFFBOARDING ==========

    private function listeOnboardings(): array
    {
        $onboardings = Onboarding::with('employe', 'template')
            ->whereIn('statut', ['en_attente', 'en_cours'])
            ->latest()->take(10)->get();

        if ($onboardings->isEmpty()) return $this->response('Aucun onboarding en cours.', 'onboarding');
        $msg = "**Onboardings en cours**\n\n";
        foreach ($onboardings as $o) {
            $nom = $o->employe ? "{$o->employe->prenom} {$o->employe->nom}" : 'N/A';
            $tpl = $o->template ? $o->template->titre : 'Standard';
            $msg .= "• **{$nom}** — {$tpl} — *{$o->statut}*\n";
        }
        return $this->response($msg, 'onboarding');
    }

    private function listeOffboardings(): array
    {
        $offboardings = Offboarding::with('employe')
            ->whereIn('statut', ['planifie', 'en_cours'])->latest()->take(10)->get();
        if ($offboardings->isEmpty()) return $this->response('Aucun départ planifié.', 'offboarding');

        $msg = "**Départs planifiés**\n\n";
        foreach ($offboardings as $o) {
            $nom = $o->employe ? "{$o->employe->prenom} {$o->employe->nom}" : 'N/A';
            $date = $o->date_depart ? $o->date_depart->format('d/m/Y') : 'Non définie';
            $msg .= "• **{$nom}** — {$date} — *{$o->statut}*\n";
        }
        return $this->response($msg, 'offboarding');
    }

    private function createOnboardingOuOffboarding(string $message): array
    {
        if (preg_match('/offboarding|d[ée]part/u', $message)) {
            if (!preg_match('/(\d+)/u', $message, $m)) {
                return $this->response('Précisez l\'ID de l\'employé.', 'offboarding');
            }
            $employe = Employe::find($m[1]);
            if (!$employe) return $this->response('Employé introuvable.', 'offboarding');

            $offboarding = Offboarding::create([
                'employe_id' => $employe->id,
                'type' => preg_match('/d[ée]mission|volontaire/u', $message) ? 'volontaire' : 'licenciement',
                'statut' => 'planifie',
                'date_depart' => now()->addMonth(),
                'motif' => 'Départ planifié via assistant',
            ]);
            return $this->response(
                "✅ **Offboarding planifié**\n\n• {$employe->prenom} {$employe->nom}\n• Date : " . $offboarding->date_depart->format('d/m/Y'),
                'offboarding', ['offboarding' => $offboarding]
            );
        }

        if (!preg_match('/(\d+)/u', $message, $m)) {
            return $this->response('Précisez l\'ID de l\'employé.', 'onboarding');
        }
        $employe = Employe::find($m[1]);
        if (!$employe) return $this->response('Employé introuvable.', 'onboarding');

        $onboarding = Onboarding::create([
            'employe_id' => $employe->id,
            'statut' => 'en_attente',
            'etapes' => ['Accueil', 'Remise matériel', 'Formation initiale', 'Présentation équipe'],
            'date_debut' => now(),
        ]);
        return $this->response(
            "✅ **Onboarding créé**\n\n• {$employe->prenom} {$employe->nom}\n• 4 étapes planifiées\n• Statut : En attente",
            'onboarding', ['onboarding' => $onboarding]
        );
    }

    // ========== DÉPARTEMENTS ==========

    private function repartitionDepartements(): array
    {
        $departements = Departement::withCount('employes')->get();
        if ($departements->isEmpty()) return $this->response('Aucun département configuré.', 'departements');

        $total = $departements->sum('employes_count');
        $msg = "**Répartition par département** (total : {$total})\n\n";
        foreach ($departements as $d) {
            $pct = $total > 0 ? round(($d->employes_count / $total) * 100) : 0;
            $bar = str_repeat('█', max(1, (int)($pct / 5)));
            $msg .= "• **{$d->nom}** : {$d->employes_count} employés ({$pct}%)\n";
        }
        return $this->response($msg, 'departements');
    }

    private function createDepartement(string $message): array
    {
        $nom = 'Nouveau département';
        if (preg_match('/nom\s*["\']?([^"\'\,]+)/u', $message, $m)) $nom = trim($m[1]);

        $dep = Departement::create(['nom' => $nom]);
        return $this->response("✅ **Département créé**\n\n• **{$dep->nom}**\n• Vous pouvez ajouter une description depuis l'interface.", 'departements');
    }

    // ========== PRÉDICTIONS IA ==========

    private function predictionsRecentes(): array
    {
        $predictions = PredictionIA::with('employe')->latest()->take(10)->get();
        if ($predictions->isEmpty()) {
            return $this->response('Aucune prédiction. Utilisez l\'onglet IA & Analytics pour en générer.', 'predictions');
        }
        $msg = "**Dernières prédictions IA**\n\n";
        foreach ($predictions as $p) {
            $nom = $p->employe ? "{$p->employe->prenom} {$p->employe->nom}" : 'N/A';
            $type = $p->type_prediction === 'turnover' ? 'Risque départ' : 'Performance';
            $msg .= "• **{$nom}** — {$type} : " . round($p->valeur * 100) . "%\n";
        }
        return $this->response($msg, 'predictions', ['predictions' => $predictions]);
    }

    private function statsTurnover(): array
    {
        $total = Employe::count();
        $suspendus = Employe::where('statut', 'suspendu')->count();
        $taux = $total > 0 ? round(($suspendus / $total) * 100, 1) : 0;
        $msg = "**Analyse du turnover**\n\n• Taux : **{$taux}%**\n• Total : **{$total}**\n• Suspendus : **{$suspendus}**\n";

        $risque = PredictionIA::where('type_prediction', 'turnover')
            ->where('valeur', '>=', 0.7)->with('employe')->latest()->take(5)->get();
        if ($risque->isNotEmpty()) {
            $msg .= "\n⚠️ Employés à risque :\n";
            foreach ($risque as $p) {
                $nom = $p->employe ? "{$p->employe->prenom} {$p->employe->nom}" : 'N/A';
                $msg .= "• {$nom} (" . round($p->valeur * 100) . "%)\n";
            }
        }
        return $this->response($msg, 'turnover');
    }

    private function employesRisque(): array
    {
        $risque = PredictionIA::where('type_prediction', 'turnover')
            ->where('valeur', '>=', 0.7)->with('employe')->latest()->take(10)->get();
        if ($risque->isEmpty()) {
            return $this->response('Aucun employé à risque détecté.', 'predictions');
        }
        $msg = "**⚠️ Employés à risque de départ**\n\n";
        foreach ($risque as $p) {
            $nom = $p->employe ? "{$p->employe->prenom} {$p->employe->nom}" : 'N/A';
            $msg .= "• **{$nom}** — Risque : " . round($p->valeur * 100) . "%\n";
        }
        return $this->response($msg, 'predictions');
    }

    // ========== INVITATION ==========

    private function inviteEmploye(string $message): array
    {
        if (!preg_match('/(\d+)/u', $message, $m)) {
            return $this->response('Précisez l\'ID de l\'employé. Ex: "Invite l\'employé 5".', 'employes');
        }
        $employe = Employe::find($m[1]);
        if (!$employe) return $this->response('Employé introuvable.', 'employes');
        if ($employe->user_id) return $this->response("{$employe->prenom} {$employe->nom} a déjà un compte.", 'employes');

        $password = Str::random(12);
        $user = User::create([
            'name' => "{$employe->prenom} {$employe->nom}",
            'email' => $employe->email,
            'password' => bcrypt($password),
        ]);
        $user->assignRole('Employe');
        $employe->update(['user_id' => $user->id]);
        $user->notify(new EmployeInvite($employe, $password));

        return $this->response(
            "✅ **Compte créé pour {$employe->prenom} {$employe->nom}**\n\n"
            . "• Email : {$employe->email}\n• Mot de passe temporaire envoyé par email.",
            'employes', ['user' => $user]
        );
    }

    // ========== DOCUMENTS ==========

    private function generateDocument(string $message): array
    {
        if (!preg_match('/(\d+)/u', $message, $m)) {
            return $this->response('Précisez l\'ID de l\'employé.', 'documents');
        }
        $employe = Employe::find($m[1]);
        if (!$employe) return $this->response('Employé introuvable.', 'documents');

        $type = 'attestation_travail';
        if (preg_match('/contrat/u', $message)) $type = 'contrat';
        elseif (preg_match('/certificat/u', $message)) $type = 'certificat_travail';
        elseif (preg_match('/salaire|paie|bulletin/u', $message)) $type = 'bulletin';

        $url = url("/api/employes/{$employe->id}/documents/{$type}");
        return $this->response(
            "📄 **Document prêt**\n\n• Employé : {$employe->prenom} {$employe->nom}\n• Type : {$type}\n"
            . "• Téléchargement : [Cliquez ici]({$url})",
            'documents'
        );
    }

    // ========== DASHBOARD ==========

    private function dashboardComplet(): array
    {
        $total = Employe::count();
        $actifs = Employe::where('statut', 'actif')->count();
        $bulletinsMois = BulletinPaie::where('mois', now()->month)->where('annee', now()->year)->count();
        $congesAttente = Conge::where('statut', 'en_attente')->count();
        $evalMois = Evaluation::whereMonth('date', now()->month)->whereYear('date', now()->year)->count();
        $moyenne = round(Evaluation::avg('score') ?? 0, 1);

        $msg = "**📊 Tableau de bord RH**\n\n"
            . "👥 **Effectifs**\n• Total : {$total} | Actifs : {$actifs}\n\n"
            . "📄 **Bulletins du mois** : {$bulletinsMois}\n"
            . "📅 **Congés en attente** : {$congesAttente}\n"
            . "⭐ **Évaluations du mois** : {$evalMois} (moy. {$moyenne}/100)\n\n"
            . "💡 Tapez « aide » pour voir toutes les commandes.";

        return $this->response($msg, 'dashboard', [
            'total' => $total, 'actifs' => $actifs,
            'bulletins_mois' => $bulletinsMois, 'conges_attente' => $congesAttente,
        ]);
    }

    private function comparaisonPeriodes(): array
    {
        $moisCourant = now()->month;
        $moisPrecedent = now()->subMonth()->month;
        $annee = now()->year;

        $bulletinsCourant = BulletinPaie::where('mois', $moisCourant)->where('annee', $annee)->count();
        $bulletinsPrecedent = BulletinPaie::where('mois', $moisPrecedent)->where('annee', $annee)->count();
        $evalCourant = Evaluation::whereMonth('date', $moisCourant)->whereYear('date', $annee)->count();
        $evalPrecedent = Evaluation::whereMonth('date', $moisPrecedent)->whereYear('date', $annee)->count();

        $msg = "**Comparaison mensuelle**\n\n"
            . "📄 **Bulletins**\n  • Mois courant : {$bulletinsCourant}\n  • Mois précédent : {$bulletinsPrecedent}\n\n"
            . "⭐ **Évaluations**\n  • Mois courant : {$evalCourant}\n  • Mois précédent : {$evalPrecedent}\n\n";

        $diffBulletins = $bulletinsPrecedent > 0 ? round((($bulletinsCourant - $bulletinsPrecedent) / $bulletinsPrecedent) * 100) : 0;
        $diffEval = $evalPrecedent > 0 ? round((($evalCourant - $evalPrecedent) / $evalPrecedent) * 100) : 0;
        $msg .= "📈 **Tendances**\n  • Bulletins : {$diffBulletins}%\n  • Évaluations : {$diffEval}%";

        return $this->response($msg, 'dashboard');
    }

    // ========== AIDE & FALLBACK ==========

    private function salutation(): array
    {
        $prenom = auth()->user()?->name ?? 'toi';
        $heures = (int)now()->format('H');
        $moment = $heures < 12 ? 'matin' : ($heures < 17 ? 'après-midi' : 'soir');
        $msg = "Salut {$prenom} ! ☀️ Bon{$moment} !\n\n"
            . "Je suis **l'assistant RH**, dis-moi ce que tu veux faire :\n"
            . "• Voir les **congés** en attente\n"
            . "• Consulter les **bulletins**\n"
            . "• Les **effectifs** ou un employé\n"
            . "• **Approuver/refuser** une demande\n\n"
            . "Tu peux aussi taper **« aide »** pour toutes les commandes.";
        return $this->response($msg, 'salutation', [], 0.7);
    }

    private function aide(): array
    {
        return $this->response(
            "**🚀 RH Booster — Commandes disponibles**\n\n"
            . "📄 **Bulletins**\n"
            . "  • « *Génère tous les bulletins du mois* »\n"
            . "  • « *Affiche les bulletins* »\n"
            . "  • « *Statistiques des bulletins* »\n\n"
            . "👥 **Employés**\n"
            . "  • « *Combien d'employés actifs ?* »\n"
            . "  • « *Ajoute un employé (nom: X, prénom: Y, poste: Z)* »\n"
            . "  • « *Cherche l'employé matricule EMP001* »\n"
            . "  • « *Employés par département* »\n"
            . "  • « *Change le statut de l'employé 5 en suspendu* »\n"
            . "  • « *Invite l'employé 5* »\n\n"
            . "📅 **Congés**\n"
            . "  • « *Liste des congés en attente* »\n"
            . "  • « *Approuve le congé 5* »\n"
            . "  • « *Refuse le congé 5 (motif: ...)* »\n"
            . "  • « *Soldes de congés* »\n"
            . "  • « *Absences du mois* »\n\n"
            . "⭐ **Évaluations**\n"
            . "  • « *Dernières évaluations* »\n"
            . "  • « *Note l'employé 5 avec 85/100* »\n"
            . "  • « *Moyenne des évaluations* »\n\n"
            . "📋 **Contrats**\n"
            . "  • « *Liste des contrats* »\n"
            . "  • « *Crée un contrat CDI pour l'employé 5* »\n"
            . "  • « *Contrats arrivant à expiration* »\n\n"
            . "🔄 **Recrutement**\n"
            . "  • « *Offres en cours* »\n"
            . "  • « *Crée une offre (titre: ...)* »\n"
            . "  • « *Liste des candidats* »\n\n"
            . "🚀 **Onboarding / Offboarding**\n"
            . "  • « *Onboardings en cours* »\n"
            . "  • « *Crée un onboarding pour l'employé 5* »\n"
            . "  • « *Départs planifiés* »\n"
            . "  • « *Crée un offboarding pour l'employé 5* »\n\n"
            . "🏢 **Départements**\n"
            . "  • « *Répartition par département* »\n"
            . "  • « *Crée un département (nom: ...)* »\n\n"
            . "🔮 **IA & Prédictions**\n"
            . "  • « *Prédictions récentes* »\n"
            . "  • « *Analyse du turnover* »\n"
            . "  • « *Employés à risque* »\n\n"
            . "📊 **Dashboard**\n"
            . "  • « *Tableau de bord complet* »\n"
            . "  • « *Comparaison mensuelle* »",
            'aide'
        );
    }

    private function fallbackIntelligent(string $message): array
    {
        if (preg_match('/bulletins?|paie|salaire|paye/u', $message)) {
            return $this->bulletinsStats();
        }
        if (preg_match('/employ[ée]|personnel|collaborateur/u', $message)) {
            return $this->statsEmployes();
        }
        if (preg_match('/cong[ée]|absence|vacance/u', $message)) {
            return $this->listeConges();
        }
        if (preg_match('/[ée]valu|note|performance/u', $message)) {
            return $this->listeEvaluations();
        }
        if (preg_match('/contrat|cdi|cdd/u', $message)) {
            return $this->listeContrats();
        }
        if (preg_match('/recrute|offre|poste|candidat/u', $message)) {
            return $this->statsRecrutement();
        }
        if (preg_match('/onboarding|offboarding|d[ée]part|int[ée]gration/u', $message)) {
            return $this->listeOnboardings();
        }

        return $this->response(
            "Désolé, je n'ai pas compris 😅\n\n"
            . "Tu peux me dire par exemple :\n"
            . "• « *Les congés* » pour voir les demandes\n"
            . "• « *Les effectifs* » pour les stats\n"
            . "• « *Génère les bulletins* »\n"
            . "• **« aide »** pour la liste complète",
            'general', [], 0.5
        );
    }

    private function response(string $message, string $intention, array $data = [], float $confiance = 1.0): array
    {
        return [
            'reponse' => $message,
            'intention' => $intention,
            'confiance' => $confiance,
            'data' => $data,
        ];
    }
}
