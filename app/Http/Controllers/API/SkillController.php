<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Skill;
use App\Models\Employe;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SkillController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['data' => Skill::with('employes')->orderBy('categorie')->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nom' => 'required|string|max:255|unique:skills,nom',
            'categorie' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
        ]);

        return response()->json(Skill::create($data), 201);
    }

    public function update(Request $request, Skill $skill): JsonResponse
    {
        $data = $request->validate([
            'nom' => 'sometimes|string|max:255|unique:skills,nom,' . $skill->id,
            'categorie' => 'sometimes|string|max:255',
            'description' => 'nullable|string|max:1000',
        ]);

        $skill->update($data);

        return response()->json($skill);
    }

    public function destroy(Skill $skill): JsonResponse
    {
        $skill->employes()->detach();
        $skill->delete();
        return response()->json(['message' => 'Supprimé']);
    }

    public function attach(Request $request): JsonResponse
    {
        $data = $request->validate([
            'employe_id' => 'required|exists:employes,id',
            'skill_id' => 'required|exists:skills,id',
            'niveau' => 'sometimes|in:debutant,intermediaire,avance,expert',
            'certifie' => 'sometimes|boolean',
        ]);

        $employe = Employe::findOrFail($data['employe_id']);
        $employe->skills()->syncWithoutDetaching([
            $data['skill_id'] => [
                'niveau' => $data['niveau'] ?? 'intermediaire',
                'certifie' => $data['certifie'] ?? false,
            ],
        ]);

        return response()->json($employe->skills()->withPivot('niveau', 'certifie')->get());
    }

    public function detach(Request $request): JsonResponse
    {
        $data = $request->validate([
            'employe_id' => 'required|exists:employes,id',
            'skill_id' => 'required|exists:skills,id',
        ]);

        $employe = Employe::findOrFail($data['employe_id']);
        $employe->skills()->detach($data['skill_id']);

        return response()->json(['message' => 'Détaché']);
    }

    public function categories(): JsonResponse
    {
        $categories = Skill::select('categorie')->distinct()->pluck('categorie');
        return response()->json($categories);
    }
}
