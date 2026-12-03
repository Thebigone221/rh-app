<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminUserController extends Controller
{
    private function isAdmin(User $user): bool
    {
        return $user->roles->first()?->name === 'Admin';
    }

    public function index(): JsonResponse
    {
        $users = User::with('roles')->get()->map(fn($u) => [
            'id' => $u->id,
            'nom' => $u->name,
            'email' => $u->email,
            'role' => $u->roles->first()?->name ?? 'Employe',
            'statut' => $u->email_verified_at ? 'Actif' : 'Inactif',
            'is_protected' => $this->isAdmin($u),
            'avatar_url' => $u->avatar_url,
        ]);

        return response()->json(['data' => $users]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nom' => 'required|string|max:255',
            'email' => 'required|email|unique:users',
            'role' => 'required|string|in:Admin,RH,Manager,Employe',
            'password' => 'nullable|string|min:6',
        ]);

        $password = $validated['password'] ?? Str::random(12);

        $user = User::create([
            'name' => $validated['nom'],
            'email' => $validated['email'],
            'password' => Hash::make($password),
            'email_verified_at' => now(),
        ]);

        $user->assignRole($validated['role']);

        return response()->json([
            'data' => [
                'id' => $user->id,
                'nom' => $user->name,
                'email' => $user->email,
                'role' => $validated['role'],
                'statut' => 'Actif',
                'password' => $password,
            ],
        ], 201);
    }

    public function toggleStatus(User $user): JsonResponse
    {
        if ($this->isAdmin($user)) {
            return response()->json(['message' => 'Impossible de modifier un administrateur.'], 403);
        }

        if ($user->email_verified_at) {
            $user->update(['email_verified_at' => null]);
        } else {
            $user->update(['email_verified_at' => now()]);
        }

        return response()->json([
            'data' => [
                'id' => $user->id,
                'statut' => $user->email_verified_at ? 'Actif' : 'Inactif',
            ],
        ]);
    }

    public function resetPassword(User $user): JsonResponse
    {
        if ($this->isAdmin($user)) {
            return response()->json(['message' => 'Impossible de modifier un administrateur.'], 403);
        }

        $password = Str::random(12);
        $user->update(['password' => Hash::make($password)]);

        return response()->json([
            'data' => [
                'id' => $user->id,
                'password' => $password,
            ],
        ]);
    }

    public function destroy(User $user): JsonResponse
    {
        if ($this->isAdmin($user)) {
            return response()->json(['message' => 'Impossible de supprimer un administrateur.'], 403);
        }

        $user->delete();
        return response()->json(['message' => 'Utilisateur supprimé.']);
    }
}
