<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\BulletinPaie;
use App\Models\Employe;
use App\Notifications\BulletinDisponible;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Services\AuditService;
use App\Services\ImportExport\PDFService;
class BulletinPaieController extends Controller
{
    public function __construct(
        protected AuditService $auditService,
        protected PDFService $pdfService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = BulletinPaie::with('employe');
        $user = $request->user();

        if ($user->hasRole('Admin') || $user->hasRole('RH')) {
        } elseif ($user->hasRole('Manager')) {
            $employeIds = Employe::where('manager_id', $user->id)->pluck('id');
            $query->whereIn('employe_id', $employeIds);
        } else {
            $employe = Employe::where('user_id', $user->id)->first();
            $query->where('employe_id', $employe?->id ?? 0);
        }

        if ($request->has('employe_id')) {
            $query->where('employe_id', $request->employe_id);
        }

        $bulletins = $query->paginate(min((int) $request->per_page, 100) ?: 15);

        return response()->json($bulletins);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'employe_id' => 'required|exists:employes,id',
            'mois' => 'required|integer|between:1,12',
            'annee' => 'required|integer|min:2020',
            'salaire_base' => 'required|numeric|min:0',
            'primes' => 'nullable|array',
            'deductions' => 'nullable|array',
            'net_a_payer' => 'required|numeric|min:0',
            'date_generation' => 'required|date',
        ]);

        $validated['statut'] = 'genere';
        $bulletin = BulletinPaie::create($validated);
        $bulletin->load('employe');
        $this->auditService->logCreate($bulletin);

        if ($bulletin->employe->user) {
            $bulletin->employe->user->notify(new BulletinDisponible($bulletin));
        }

        return response()->json($bulletin, 201);
    }

    public function show(BulletinPaie $bulletin): JsonResponse
    {
        $user = request()->user();
        if ($user->hasRole('Employe')) {
            $employe = Employe::where('user_id', $user->id)->first();
            if (!$employe || $bulletin->employe_id !== $employe->id) {
                return response()->json(['message' => 'Accès non autorisé.'], 403);
            }
        } elseif ($user->hasRole('Manager')) {
            $isInTeam = Employe::where('id', $bulletin->employe_id)
                ->where('manager_id', $user->id)->exists();
            if (!$isInTeam) {
                return response()->json(['message' => 'Accès non autorisé.'], 403);
            }
        }

        return response()->json($bulletin->load('employe'));
    }

    public function update(Request $request, BulletinPaie $bulletin): JsonResponse
    {
        $validated = $request->validate([
            'salaire_base' => 'nullable|numeric|min:0',
            'primes' => 'nullable|array',
            'deductions' => 'nullable|array',
            'net_a_payer' => 'nullable|numeric|min:0',
            'statut' => 'nullable|in:genere,envoye,paye',
        ]);

        $old = $bulletin->getOriginal();
        $bulletin->update($validated);
        $this->auditService->logUpdate($bulletin, $old);

        return response()->json($bulletin->load('employe'));
    }

    public function destroy(BulletinPaie $bulletin): JsonResponse
    {
        $this->auditService->logDelete($bulletin);
        $bulletin->delete();

        return response()->json(['message' => 'Bulletin supprimé.']);
    }

    public function downloadPdf(BulletinPaie $bulletin): \Illuminate\Http\Response
    {
        $user = request()->user();
        if ($user->hasRole('Employe')) {
            $employe = Employe::where('user_id', $user->id)->first();
            if (!$employe || $bulletin->employe_id !== $employe->id) {
                abort(403, 'Accès non autorisé.');
            }
        } elseif ($user->hasRole('Manager')) {
            $isInTeam = Employe::where('id', $bulletin->employe_id)
                ->where('manager_id', $user->id)->exists();
            if (!$isInTeam) abort(403, 'Accès non autorisé.');
        }

        $pdfContent = $this->pdfService->generateBulletinPaie($bulletin);
        $mois = str_pad($bulletin->mois, 2, '0', STR_PAD_LEFT);
        $filename = "bulletin_{$bulletin->employe->matricule}_{$mois}_{$bulletin->annee}.pdf";

        return response($pdfContent, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$filename}\"",
        ]);
    }
}
