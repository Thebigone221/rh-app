<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\DemandeSignature;
use App\Models\Signature;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SignatureController extends Controller
{
    public function maSignature(Request $request): JsonResponse
    {
        $sig = Signature::where('user_id', $request->user()->id)->first();

        if ($request->isMethod('put')) {
            $request->validate(['image_data' => 'required|string|max:50000']);

            $sig = Signature::updateOrCreate(
                ['user_id' => $request->user()->id],
                ['image_data' => $request->image_data]
            );

            return response()->json(['message' => 'Signature enregistrée.', 'data' => $sig]);
        }

        return response()->json(['data' => $sig]);
    }

    public function demandes(Request $request)
    {
        $user = $request->user();

        if ($user->hasRole('Admin') || $user->hasRole('RH')) {
            $demandes = DemandeSignature::with('demandeur', 'signataire')
                ->orderBy('created_at', 'desc')->paginate(15);
        } else {
            $demandes = DemandeSignature::where('signataire_id', $user->id)
                ->orWhere('demandeur_id', $user->id)
                ->with('demandeur', 'signataire')
                ->orderBy('created_at', 'desc')->paginate(15);
        }

        return JsonResource::collection($demandes);
    }

    public function storeDemande(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'signataire_id' => 'required|exists:users,id',
            'titre' => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
        ]);

        $validated['demandeur_id'] = $request->user()->id;

        $demande = DemandeSignature::create($validated);

        return response()->json(
            new JsonResource($demande->load('demandeur', 'signataire')),
            201
        );
    }

    public function signer(Request $request, DemandeSignature $demande): JsonResponse
    {
        if ($demande->signataire_id !== $request->user()->id) {
            abort(403, 'Vous n\'êtes pas le signataire de cette demande.');
        }
        if ($demande->statut !== 'en_attente') {
            abort(422, 'Cette demande a déjà été traitée.');
        }

        $signature = Signature::where('user_id', $request->user()->id)->first();
        if (!$signature) {
            abort(422, 'Vous devez d\'abord enregistrer votre signature.');
        }

        $demande->update([
            'statut' => 'signee',
            'date_signature' => now(),
        ]);

        return response()->json(['message' => 'Document signé avec succès.']);
    }

    public function refuser(Request $request, DemandeSignature $demande): JsonResponse
    {
        if ($demande->signataire_id !== $request->user()->id) {
            abort(403, 'Vous n\'êtes pas le signataire de cette demande.');
        }
        if ($demande->statut !== 'en_attente') {
            abort(422, 'Cette demande a déjà été traitée.');
        }

        $request->validate(['commentaire' => 'nullable|string']);
        $demande->update([
            'statut' => 'refusee',
            'commentaire' => $request->commentaire,
        ]);

        return response()->json(['message' => 'Demande refusée.']);
    }
}
