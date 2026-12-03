<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Communication;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;

class CommunicationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $communications = Communication::with('createur')
            ->latest()
            ->paginate(min((int) $request->per_page, 100) ?: 15);

        return response()->json($communications);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'titre' => 'required|string|max:255',
            'message' => 'required|string|max:5000',
            'type' => 'nullable|string|in:annonce,newsletter,alerte,info',
            'destinataires' => 'nullable|array',
            'destinataires.*' => 'string|in:Admin,RH,Manager,Employe',
            'statut' => 'nullable|string|in:brouillon,envoye,programme',
            'priorite' => 'nullable|string|in:haute,normale,basse',
            'date_envoi' => 'nullable|date',
        ]);

        $data['cree_par'] = $request->user()->id;

        if (($data['statut'] ?? 'brouillon') === 'envoye' && empty($data['date_envoi'])) {
            $data['date_envoi'] = now();
        }

        if (!empty($data['date_envoi']) && ($data['statut'] ?? 'brouillon') === 'envoye') {
            $envoi = new \DateTime($data['date_envoi']);
            if ($envoi > new \DateTime()) {
                $data['statut'] = 'programme';
            }
        }

        $communication = Communication::create($data);

        if ($communication->statut === 'envoye') {
            $this->envoyerNotifications($communication);
        }

        return response()->json($communication->load('createur'), 201);
    }

    public function show(Communication $communication): JsonResponse
    {
        return response()->json($communication->load('createur'));
    }

    public function update(Request $request, Communication $communication): JsonResponse
    {
        $data = $request->validate([
            'titre' => 'sometimes|string|max:255',
            'message' => 'sometimes|string|max:5000',
            'type' => 'nullable|string|in:annonce,newsletter,alerte,info',
            'destinataires' => 'nullable|array',
            'destinataires.*' => 'string|in:Admin,RH,Manager,Employe',
            'statut' => 'nullable|string|in:brouillon,envoye,programme',
            'priorite' => 'nullable|string|in:haute,normale,basse',
            'date_envoi' => 'nullable|date',
        ]);

        if (($data['statut'] ?? null) === 'envoye' && empty($data['date_envoi'])) {
            $data['date_envoi'] = now();
        }

        if (!empty($data['date_envoi']) && ($data['statut'] ?? null) === 'envoye') {
            $envoi = new \DateTime($data['date_envoi']);
            if ($envoi > new \DateTime()) {
                $data['statut'] = 'programme';
            }
        }

        $communication->update($data);

        if ($communication->statut === 'envoye') {
            $this->envoyerNotifications($communication);
        }

        return response()->json($communication->load('createur'));
    }

    public function destroy(Communication $communication): JsonResponse
    {
        $communication->delete();
        return response()->json(['message' => 'Supprimé']);
    }

    private function envoyerNotifications(Communication $communication): void
    {
        $destinataires = $communication->destinataires ?? ['Admin', 'RH', 'Manager', 'Employe'];

        $users = User::whereHas('roles', function ($q) use ($destinataires) {
            $q->whereIn('name', $destinataires);
        })->get();

        if ($users->isEmpty()) return;

        Notification::send($users, new \App\Notifications\CommunicationEnvoyee($communication));
    }
}
