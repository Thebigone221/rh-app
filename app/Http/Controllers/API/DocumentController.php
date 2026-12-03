<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\Employe;
use App\Services\ImportExport\PDFService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\StreamedResponse;

class DocumentController extends Controller
{
    public function __construct(protected PDFService $pdfService) {}
    public function index(Request $request): JsonResponse
    {
        $query = Document::with('employe');

        $user = $request->user();
        if ($user->hasRole('Employe')) {
            $employe = Employe::where('user_id', $user->id)->first();
            if ($employe) {
                $query->where('employe_id', $employe->id);
            }
        } elseif ($user->hasRole('Manager')) {
            $employeIds = Employe::where('manager_id', $user->id)->pluck('id');
            $query->whereIn('employe_id', $employeIds);
        }

        if ($request->has('categorie')) {
            $query->where('categorie', $request->categorie);
        }
        if ($request->has('q')) {
            $q = $request->q;
            $query->where(function ($qry) use ($q) {
                    $qry->where('nom', 'like', "%{$q}%")
                        ->orWhereHas('employe', fn($e) => $e->where('prenom', 'like', "%{$q}%")->orWhere('nom', 'like', "%{$q}%"));
                });
        }

        return response()->json(['data' => $query->latest()->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nom' => 'required|string|max:255',
            'extension' => 'nullable|string|max:10',
            'categorie' => 'required|string|max:255',
            'employe_id' => 'required|exists:employes,id',
            'fichier_path' => 'nullable|string|max:500',
            'taille' => 'nullable|string|max:50',
        ]);

        return response()->json(Document::create($data), 201);
    }

    public function show(Document $document): JsonResponse
    {
        return response()->json($document->load('employe'));
    }

    public function update(Request $request, Document $document): JsonResponse
    {
        $data = $request->validate([
            'nom' => 'sometimes|string|max:255',
            'categorie' => 'sometimes|string|max:255',
            'employe_id' => 'sometimes|exists:employes,id',
            'taille' => 'nullable|string|max:50',
        ]);

        $document->update($data);

        return response()->json($document);
    }

    public function destroy(Document $document): JsonResponse
    {
        $document->delete();
        return response()->json(['message' => 'Supprimé']);
    }

    public function generate(Employe $employe, string $type): StreamedResponse|JsonResponse
    {
        $allowedTypes = [
            'attestation-travail', 'contrat-travail', 'certificat-emploi',
            'lettre-embauche', 'lettre-fin-contrat', 'lettre-avertissement',
            'lettre-promotion', 'lettre-mutation', 'lettre-disciplinaire',
        ];

        if (!in_array($type, $allowedTypes)) {
            return response()->json(['message' => "Type de document '{$type}' non supporté."], 422);
        }

        try {
            $pdfContent = $this->pdfService->generateDocument($employe, $type);
            $filename = "{$type}-{$employe->matricule}-" . now()->format('Y-m-d') . '.pdf';

            return response()->streamDownload(function () use ($pdfContent) {
                echo $pdfContent;
            }, $filename, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => "inline; filename=\"{$filename}\"",
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Erreur lors de la génération du document.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
