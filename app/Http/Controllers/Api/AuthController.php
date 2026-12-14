<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UtilisateurResource;
use App\Models\User;
use App\Services\InscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Connexion : échange courriel + mot de passe contre un jeton Sanctum.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'courriel' => ['required', 'email'],
            'mot_de_passe' => ['required', 'string'],
            'appareil' => ['nullable', 'string', 'max:100'],
        ]);

        $utilisateur = User::query()->where('courriel', $data['courriel'])->first();

        if ($utilisateur === null || ! Hash::check($data['mot_de_passe'], $utilisateur->mot_de_passe)) {
            throw ValidationException::withMessages([
                'courriel' => ['Identifiants invalides.'],
            ]);
        }

        $token = $utilisateur->createToken($data['appareil'] ?? 'api-v1');

        return $this->reponseToken($utilisateur, $token->plainTextToken);
    }

    /**
     * Alias sémantique de `POST /auth/token` pour les clients mobiles.
     */
    public function login(Request $request): JsonResponse
    {
        return $this->store($request);
    }

    /**
     * Inscription mobile : même validation que le Web, sans reCAPTCHA
     * (l'application Android gère sa propre vérification anti-robot).
     */
    public function register(Request $request, InscriptionService $inscriptions): JsonResponse
    {
        $data = $request->validate([
            'nom' => ['required', 'string', 'max:100'],
            'prenom' => ['required', 'string', 'max:100'],
            'courriel' => ['required', 'email', 'max:191', 'unique:utilisateur,courriel'],
            'id_ville' => ['required', 'integer', 'exists:ville,id_ville'],
            'id_quartier' => ['nullable', 'integer', 'exists:quartier,id_quartier'],
            'telephone' => ['nullable', 'string', 'max:30'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'mot_de_passe' => ['required', 'confirmed', Password::min(8)],
            'locale' => ['nullable', 'in:fr,en'],
            'appareil' => ['nullable', 'string', 'max:100'],
        ]);

        $utilisateur = $inscriptions->creer($data, $data['locale'] ?? null);
        $token = $utilisateur->createToken($data['appareil'] ?? 'api-v1');

        return $this->reponseToken($utilisateur, $token->plainTextToken, 201);
    }

    public function me(Request $request): JsonResponse
    {
        $utilisateur = $request->user();
        $utilisateur->load(['ville', 'quartier', 'parametre']);

        return response()->json([
            'data' => (new UtilisateurResource($utilisateur))->resolve(),
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['statut' => 'deconnecte']);
    }

    private function reponseToken(User $utilisateur, string $token, int $statut = 200): JsonResponse
    {
        $utilisateur->load(['ville', 'quartier', 'parametre']);

        return response()->json([
            'data' => [
                'token' => $token,
                'token_type' => 'Bearer',
                'utilisateur' => (new UtilisateurResource($utilisateur))->resolve(),
            ],
        ], $statut);
    }
}
