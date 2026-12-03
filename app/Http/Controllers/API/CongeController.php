<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Conge;
use App\Models\Employe;
use App\Models\User;
use App\Notifications\CongeApprouve;
use App\Notifications\CongeRefuse;
use App\Notifications\CongeSoumis;
use App\Services\AuditService;
use App\Http\Resources\CongeResource;
use App\Models\CongeBalance;
use App\Services\CongeBalanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CongeController extends Controller
{
    public function __construct(
        protected AuditService $auditService,
        protected CongeBalanceService $balanceService,
    ) {}
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();
        $query = Conge::with('employe', 'validateur');

        if ($user->hasRole('Employe')) {
            $employe = Employe::where('user_id', $user->id)->first();
            $query->where('employe_id', $employe?->id ?? 0);
        } elseif ($user->hasRole('Manager')) {
            $employeIds = Employe::where('manager_id', $user->id)->pluck('id');
            $query->whereIn('employe_id', $employeIds);
        }

        if ($request->has('statut')) {
            $query->where('statut', $request->statut);
        }
        if ($request->has('employe_id')) {
            $query->where('employe_id', $request->employe_id);
        }
        if ($request->has('type')) {
            $validTypes = ['annuel','maladie','maternite','exceptionnel','sans_solde'];
            if (in_array($request->type, $validTypes)) {
                $query->where('type', $request->type);
            }
        }
        if ($q = $request->get('q')) {
            $query->where(function ($sub) use ($q) {
                $sub->where('motif', 'like', "%{$q}%")
                    ->orWhereHas('employe', fn($e) => $e->where('prenom', 'like', "%{$q}%")->orWhere('nom', 'like', "%{$q}%"));
            });
        }

        $conges = $query->paginate(min((int) $request->per_page, 100) ?: 15);

        return CongeResource::collection($conges);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'employe_id' => 'required|exists:employes,id',
            'type' => 'required|in:annuel,maladie,maternite,exceptionnel,sans_solde',
            'date_debut' => 'required|date',
            'date_fin' => 'required|date|after_or_equal:date_debut',
            'motif' => 'nullable|string|max:1000',
        ]);

        $user = $request->user();
        if ($user->hasRole('Employe')) {
            $employe = Employe::where('user_id', $user->id)->first();
            if (!$employe || $validated['employe_id'] !== $employe->id) {
                return response()->json(['message' => 'Vous ne pouvez créer une demande que pour vous-même.'], 403);
            }
        } elseif ($user->hasRole('Manager')) {
            $isInTeam = Employe::where('id', $validated['employe_id'])
                ->where('manager_id', $user->id)->exists();
            if (!$isInTeam) {
                return response()->json(['message' => 'Cet employé ne fait pas partie de votre équipe.'], 403);
            }
        }

        $from = \Carbon\Carbon::parse($validated['date_debut']);
        $to = \Carbon\Carbon::parse($validated['date_fin']);
        $validated['duree'] = $from->diffInDays($to) + 1;

        $employeRec = Employe::findOrFail($validated['employe_id']);
        $check = $this->balanceService->peutPrendre($employeRec, $validated['duree'], $validated['type']);
        if (!$check['ok']) {
            return response()->json(['message' => $check['message']], 422);
        }

        $conge = Conge::create($validated);
        $conge->load('employe');
        $this->auditService->logCreate($conge);

        $notifyUsers = User::whereHas('roles', function ($q) {
            $q->whereIn('name', ['Admin', 'RH', 'Manager']);
        })->get();

        foreach ($notifyUsers as $notifiable) {
            if ($notifiable->hasRole('Manager')) {
                $isManagerOf = Employe::where('id', $conge->employe_id)
                    ->where('manager_id', $notifiable->id)->exists();
                if (!$isManagerOf) continue;
            }
            $notifiable->notify(new CongeSoumis($conge));
        }

        return response()->json($conge->load('employe', 'validateur'), 201);
    }

    public function show(Conge $conge): JsonResponse
    {
        $user = request()->user();
        if ($user->hasRole('Employe')) {
            $employe = Employe::where('user_id', $user->id)->first();
            if (!$employe || $conge->employe_id !== $employe->id) {
                return response()->json(['message' => 'Accès non autorisé.'], 403);
            }
        } elseif ($user->hasRole('Manager')) {
            $isInTeam = Employe::where('id', $conge->employe_id)
                ->where('manager_id', $user->id)->exists();
            if (!$isInTeam) {
                return response()->json(['message' => 'Accès non autorisé.'], 403);
            }
        }

        return response()->json($conge->load('employe', 'validateur'));
    }

    public function update(Request $request, Conge $conge): JsonResponse
    {
        $user = $request->user();
        if ($user->hasRole('Employe')) {
            $employe = Employe::where('user_id', $user->id)->first();
            if (!$employe || $conge->employe_id !== $employe->id) {
                return response()->json(['message' => 'Accès non autorisé.'], 403);
            }
        } elseif ($user->hasRole('Manager')) {
            $isInTeam = Employe::where('id', $conge->employe_id)
                ->where('manager_id', $user->id)->exists();
            if (!$isInTeam) {
                return response()->json(['message' => 'Accès non autorisé.'], 403);
            }
        }

        $validated = $request->validate([
            'type' => 'nullable|in:annuel,maladie,maternite,exceptionnel,sans_solde',
            'date_debut' => 'nullable|date',
            'date_fin' => 'nullable|date|after_or_equal:date_debut',
            'motif' => 'nullable|string|max:1000',
        ]);

        if (isset($validated['date_debut']) && isset($validated['date_fin'])) {
            $from = \Carbon\Carbon::parse($validated['date_debut']);
            $to = \Carbon\Carbon::parse($validated['date_fin']);
            $validated['duree'] = $from->diffInDays($to) + 1;
        }

        $old = $conge->getOriginal();
        $conge->update($validated);
        $this->auditService->logUpdate($conge, $old);

        return response()->json($conge->load('employe', 'validateur'));
    }

    public function balance(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($request->has('employe_id') && $user->hasAnyRole(['Admin', 'RH'])) {
            $employe = Employe::find($request->employe_id);
        } else {
            $employe = Employe::where('user_id', $user->id)->first();
        }

        if (!$employe) {
            return response()->json(['message' => 'Aucune fiche employé trouvée.'], 404);
        }

        $solde = $this->balanceService->soldeAnnuel($employe);
        $soldeExceptionnel = $this->balanceService->soldeExceptionnel($employe);
        $balance = $this->balanceService->getOrCreate($employe);

        return response()->json([
            'solde_annuel' => $solde,
            'solde_exceptionnel' => $soldeExceptionnel,
            'jours_acquis' => $balance->jours_acquis_annuel,
            'jours_pris' => $balance->jours_pris_annuel,
            'jours_reportes' => $balance->jours_reportes,
            'jours_exceptionnels_pris' => $balance->jours_exceptionnels_pris,
            'bonus_anciennete' => $this->balanceService->calculerBonusAnciennete($employe),
            'enfant_a_charge' => $balance->enfant_a_charge,
        ]);
    }

    public function updateEnfant(Request $request): JsonResponse
    {
        $request->validate([
            'employe_id' => 'required|exists:employes,id',
            'enfant_a_charge' => 'required|integer|min:0|max:20',
        ]);

        $balance = CongeBalance::firstOrCreate(
            ['employe_id' => $request->employe_id],
            ['annee_courante' => now()->year, 'enfant_a_charge' => 0]
        );

        $balance->update(['enfant_a_charge' => $request->enfant_a_charge]);

        return response()->json([
            'message' => 'Nombre d\'enfants à charge mis à jour.',
            'enfant_a_charge' => $balance->enfant_a_charge,
        ]);
    }

    public function destroy(Conge $conge): JsonResponse
    {
        $user = request()->user();
        if ($user->hasRole('Employe')) {
            $employe = Employe::where('user_id', $user->id)->first();
            if (!$employe || $conge->employe_id !== $employe->id) {
                return response()->json(['message' => 'Accès non autorisé.'], 403);
            }
        } elseif ($user->hasRole('Manager')) {
            $isInTeam = Employe::where('id', $conge->employe_id)
                ->where('manager_id', $user->id)->exists();
            if (!$isInTeam) {
                return response()->json(['message' => 'Accès non autorisé.'], 403);
            }
        }

        if (in_array($conge->statut, ['approuve', 'en_attente'], true)) {
            if (in_array($conge->type, ['annuel', 'exceptionnel'], true)) {
                $this->balanceService->restituer($conge->employe, $conge->duree, $conge->type);
            }
        }

        $this->auditService->logDelete($conge);
        $conge->delete();

        return response()->json(['message' => 'Congé supprimé.']);
    }

    public function updateStatus(Request $request, Conge $conge): JsonResponse
    {
        $user = $request->user();

        // Interdire l'auto-approbation : un utilisateur ne peut pas valider son propre congé
        $conge->load('employe');
        if ($conge->employe->user_id === $user->id) {
            return response()->json(['message' => 'Vous ne pouvez pas approuver ou refuser votre propre demande de congé.'], 403);
        }

        if ($user->hasRole('Manager')) {
            $isInTeam = Employe::where('id', $conge->employe_id)
                ->where('manager_id', $user->id)->exists();
            if (!$isInTeam) {
                return response()->json(['message' => 'Cet employé ne fait pas partie de votre équipe.'], 403);
            }
        }

        $validated = $request->validate([
            'statut' => 'required|in:approuve,refuse',
        ]);

        if ($conge->statut === $validated['statut']) {
            return response()->json(['message' => 'Le statut est déjà "' . $validated['statut'] . '".'], 422);
        }

        $old = $conge->getOriginal();
        $conge->update([
            'statut' => $validated['statut'],
            'valide_par' => $user->id,
        ]);
        $this->auditService->logUpdate($conge, $old);

        $employeRec = $conge->employe;

        if ($validated['statut'] === 'approuve') {
            $this->balanceService->consommer($employeRec, $conge->duree, $conge->type);
            $employeRec->update(['statut' => 'conge']);
            if ($employeRec->user) {
                $employeRec->user->notify(new CongeApprouve($conge));
            }
        } elseif ($old['statut'] === 'approuve') {
            if (in_array($conge->type, ['annuel', 'exceptionnel'], true)) {
                $this->balanceService->restituer($employeRec, $conge->duree, $conge->type);
            }
            if ($employeRec->user) {
                $employeRec->user->notify(new CongeRefuse($conge));
            }
        } else {
            if ($employeRec->user) {
                $employeRec->user->notify(new CongeRefuse($conge));
            }
        }

        return response()->json($conge->load('employe', 'validateur'));
    }
}
