<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Candidat;
use App\Models\Employe;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CandidatureController extends Controller
{
    public function mesCandidatures(Request $request): JsonResponse
    {
        $user = $request->user();
        $employe = Employe::where('user_id', $user->id)->first();
        $email = $employe ? $employe->email : $user->email;
        return response()->json(Candidat::where('email', $email)->with('offre')->get());
    }
}
