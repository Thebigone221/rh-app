<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Meeting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MeetingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Meeting::with('organisateur');

        if ($request->has('month') && $request->has('year')) {
            $query->whereMonth('date', $request->integer('month'))
                ->whereYear('date', $request->integer('year'));
        }

        $user = $request->user();
        if (!$user->hasRole(['Admin', 'RH'])) {
            $query->where('user_id', $user->id);
        }

        $meetings = $query->orderBy('date', 'desc')->paginate(20);
        return response()->json($meetings);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'titre' => 'required|string|max:255',
            'description' => 'nullable|string',
            'date' => 'required|date',
            'heure' => 'nullable|date_format:H:i',
            'lieu' => 'nullable|string|max:255',
            'statut' => 'nullable|in:planifiee,terminee,annulee',
        ]);

        $validated['user_id'] = $request->user()->id;
        $meeting = Meeting::create($validated);

        return response()->json($meeting->load('organisateur'), 201);
    }

    public function show(Meeting $meeting): JsonResponse
    {
        return response()->json($meeting->load('organisateur'));
    }

    public function update(Request $request, Meeting $meeting): JsonResponse
    {
        $validated = $request->validate([
            'titre' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'date' => 'sometimes|date',
            'heure' => 'nullable|date_format:H:i',
            'lieu' => 'nullable|string|max:255',
            'statut' => 'nullable|in:planifiee,terminee,annulee',
        ]);

        $meeting->update($validated);
        return response()->json($meeting->load('organisateur'));
    }

    public function destroy(Meeting $meeting): JsonResponse
    {
        $meeting->delete();
        return response()->json(['message' => 'Réunion supprimée.']);
    }
}
