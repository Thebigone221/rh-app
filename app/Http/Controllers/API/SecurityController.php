<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SecurityController extends Controller
{
    public function loginHistory(): JsonResponse
    {
        $sessions = DB::table('sessions')
            ->join('users', 'sessions.user_id', '=', 'users.id')
            ->select(
                'sessions.id',
                'sessions.user_id',
                'users.name as user_name',
                'sessions.ip_address',
                'sessions.user_agent',
                'sessions.last_activity'
            )
            ->orderByDesc('sessions.last_activity')
            ->limit(50)
            ->get();

        return response()->json($sessions);
    }

    public function activeSessions(): JsonResponse
    {
        $now = now()->timestamp;

        $sessions = DB::table('sessions')
            ->join('users', 'sessions.user_id', '=', 'users.id')
            ->select(
                'sessions.id',
                'sessions.user_id',
                'users.name as user_name',
                'sessions.ip_address',
                'sessions.user_agent',
                'sessions.last_activity'
            )
            ->where('sessions.last_activity', '>=', $now - config('session.lifetime', 120) * 60)
            ->orderByDesc('sessions.last_activity')
            ->get();

        return response()->json($sessions);
    }

    public function revokeSession(string $sessionId): JsonResponse
    {
        $deleted = DB::table('sessions')->where('id', $sessionId)->delete();

        if (!$deleted) {
            return response()->json(['message' => 'Session non trouvée.'], 404);
        }

        return response()->json(['message' => 'Session révoquée avec succès.']);
    }

    public function updatePasswordPolicy(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'min_length' => 'required|integer|min:6|max:128',
            'require_uppercase' => 'required|boolean',
            'require_lowercase' => 'required|boolean',
            'require_numbers' => 'required|boolean',
            'require_special' => 'required|boolean',
            'max_age_days' => 'required|integer|min:1|max:365',
        ]);

        $path = storage_path('app/password_policy.json');
        file_put_contents($path, json_encode($validated, JSON_PRETTY_PRINT));

        return response()->json(['message' => 'Politique de mot de passe mise à jour.', 'policy' => $validated]);
    }
}
