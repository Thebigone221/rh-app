<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Conge;
use App\Models\Employe;
use App\Models\Evaluation;
use App\Models\EvaluationCycle;
use App\Models\Formation;
use App\Models\Objectif;
use App\Models\Tache;
use App\Models\Meeting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CalendarController extends Controller
{
    public function events(Request $request): JsonResponse
    {
        $mois = $request->integer('month', now()->month);
        $annee = $request->integer('year', now()->year);
        $user = $request->user();

        $employeIds = null;
        if ($user->hasRole('Employe')) {
            $emp = Employe::where('user_id', $user->id)->first();
            $employeIds = $emp ? [$emp->id] : [];
        } elseif ($user->hasRole('Manager')) {
            $employeIds = Employe::where('manager_id', $user->id)->pluck('id')->toArray();
        }

        $startOfMonth = now()->setDay(1)->setMonth($mois)->setYear($annee)->startOfMonth()->toDateString();
        $endOfMonth = now()->setDay(1)->setMonth($mois)->setYear($annee)->endOfMonth()->toDateString();

        // Congés (ceux qui chevauchent le mois courant)
        $congeQuery = Conge::with('employe')
            ->where('date_debut', '<=', $endOfMonth)
            ->where('date_fin', '>=', $startOfMonth);
        if ($employeIds !== null) {
            $congeQuery->whereIn('employe_id', $employeIds);
        }
        $conges = $congeQuery->get()->map(fn ($c) => [
            'id' => "conge-{$c->id}",
            'titre' => ($c->employe ? $c->employe->prenom.' '.$c->employe->nom : 'N/A').' - '.$c->type,
            'date_debut' => $c->date_debut?->format('Y-m-d'),
            'date_fin' => $c->date_fin?->format('Y-m-d'),
            'type' => 'conge',
            'statut' => $c->statut,
        ]);

        // Évaluations
        $evalQuery = Evaluation::with('employe')
            ->whereMonth('date', $mois)
            ->whereYear('date', $annee);
        if ($employeIds !== null) {
            $evalQuery->whereIn('employe_id', $employeIds);
        }
        $evaluations = $evalQuery->get()->map(fn ($e) => [
            'id' => "eval-{$e->id}",
            'titre' => 'Évaluation: '.($e->employe ? $e->employe->prenom.' '.$e->employe->nom : 'N/A'),
            'date_debut' => $e->date?->format('Y-m-d'),
            'date_fin' => $e->date?->format('Y-m-d'),
            'type' => 'reunion',
            'score' => $e->score,
        ]);

        // Formations (celles qui chevauchent le mois courant)

        $formQuery = Formation::with('employes')
            ->where('date_debut', '<=', $endOfMonth)
            ->where(function ($q) use ($startOfMonth) {
                $q->whereNull('date_fin')
                    ->orWhere('date_fin', '>=', $startOfMonth);
            });
        if ($employeIds !== null) {
            $formQuery->whereHas('employes', fn ($q) => $q->whereIn('employe_id', $employeIds));
        }
        $formations = $formQuery->get()->map(fn ($f) => [
            'id' => "formation-{$f->id}",
            'titre' => $f->titre,
            'date_debut' => $f->date_debut?->format('Y-m-d'),
            'date_fin' => $f->date_fin?->format('Y-m-d'),
            'type' => 'formation',
            'statut' => $f->statut ?? 'planifie',
        ]);

        // Tâches (échéance dans le mois courant)
        $tacheQuery = Tache::with('assignee')
            ->whereNotNull('date_echeance')
            ->whereYear('date_echeance', $annee)
            ->whereMonth('date_echeance', $mois);
        if ($employeIds !== null) {
            $tacheQuery->whereIn('assignee_id', $employeIds);
        }
        $taches = $tacheQuery->get()->map(fn ($t) => [
            'id' => "tache-{$t->id}",
            'titre' => $t->titre,
            'date_debut' => $t->date_echeance?->format('Y-m-d'),
            'date_fin' => $t->date_echeance?->format('Y-m-d'),
            'type' => 'tache',
            'priorite' => $t->priorite,
            'statut' => $t->statut,
        ]);

        // Objectifs (date_fin dans le mois courant ou en cours)
        $objQuery = Objectif::with('employe')
            ->whereNotNull('date_fin')
            ->where('date_fin', '>=', $startOfMonth);
        if ($employeIds !== null) {
            $objQuery->whereIn('employe_id', $employeIds);
        }
        $objectifs = $objQuery->get()->map(fn ($o) => [
            'id' => "objectif-{$o->id}",
            'titre' => 'Objectif: '.$o->titre,
            'date_debut' => $o->date_debut?->format('Y-m-d'),
            'date_fin' => $o->date_fin?->format('Y-m-d'),
            'type' => 'tache',
            'statut' => $o->statut,
        ]);

        // Cycles d'évaluation (ceux qui chevauchent le mois courant)
        $cycles = EvaluationCycle::where('date_debut', '<=', $endOfMonth)
            ->where(function ($q) use ($startOfMonth) {
                $q->whereNull('date_fin')
                    ->orWhere('date_fin', '>=', $startOfMonth);
            })
            ->get()
            ->map(fn ($c) => [
                'id' => "cycle-{$c->id}",
                'titre' => 'Cycle: '.$c->titre,
                'date_debut' => $c->date_debut?->format('Y-m-d'),
                'date_fin' => $c->date_fin?->format('Y-m-d'),
                'type' => 'reunion',
                'statut' => $c->statut,
            ]);

        // Meetings (dans le mois courant)
        $meetingQuery = Meeting::with('organisateur')
            ->whereYear('date', $annee)
            ->whereMonth('date', $mois);
        if ($employeIds !== null) {
            $meetingQuery->whereIn('organisateur_id', $employeIds);
        }
        $meetings = $meetingQuery->get()->map(fn ($m) => [
            'id' => "meeting-{$m->id}",
            'titre' => $m->titre,
            'date_debut' => $m->date?->format('Y-m-d'),
            'date_fin' => $m->date?->format('Y-m-d'),
            'type' => 'reunion',
            'statut' => $m->statut,
        ]);

        return response()->json(compact(
            'conges', 'evaluations', 'formations', 'taches', 'objectifs', 'cycles', 'meetings'
        ));
    }
}
