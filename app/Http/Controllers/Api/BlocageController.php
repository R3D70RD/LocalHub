<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\BlocageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BlocageController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $bloques = $request->user()->blocages()->with('bloque')->get()->map(fn ($blocage) => [
            'id' => $blocage->bloque?->id_utilisateur,
            'nom' => $blocage->bloque?->nom,
            'prenom' => $blocage->bloque?->prenom,
            'avatar_path' => $blocage->bloque?->avatar_path,
            'avatar_url' => $blocage->bloque?->avatarUrl(),
        ])->filter(fn ($item) => $item['id'] !== null)->values();

        return response()->json(['data' => $bloques]);
    }

    public function store(Request $request, User $utilisateur, BlocageService $blocages): JsonResponse
    {
        abort_if((int) $request->user()->id_utilisateur === (int) $utilisateur->id_utilisateur, 422);

        $blocages->bloquer($request->user(), $utilisateur);

        return response()->json(null, 204);
    }

    public function destroy(Request $request, User $utilisateur, BlocageService $blocages): JsonResponse
    {
        abort_if((int) $request->user()->id_utilisateur === (int) $utilisateur->id_utilisateur, 422);

        $blocages->debloquer($request->user(), $utilisateur);

        return response()->json(null, 204);
    }
}
