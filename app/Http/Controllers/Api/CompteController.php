<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PublicationResource;
use App\Http\Resources\UtilisateurResource;
use App\Models\Quartier;
use App\Models\Ville;
use App\Services\StockageFichierService;
use App\Support\Geohash;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class CompteController extends Controller
{
    public function __construct(private readonly StockageFichierService $fichiers) {}

    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->load(['ville', 'quartier', 'parametre']);

        $publications = $user->publications()
            ->with(['utilisateur', 'category', 'medias'])
            ->withCount(['commentaires', 'reactions'])
            ->latest('id_publication')
            ->limit(20)
            ->get();

        $bloques = $user->blocages()->with('bloque')->get()->map(fn ($blocage) => [
            'id' => $blocage->bloque?->id_utilisateur,
            'nom' => $blocage->bloque?->nom,
            'prenom' => $blocage->bloque?->prenom,
            'avatar_path' => $blocage->bloque?->avatar_path,
            'avatar_url' => $blocage->bloque?->avatarUrl(),
        ])->filter(fn ($item) => $item['id'] !== null)->values();

        return response()->json([
            'data' => [
                'utilisateur' => (new UtilisateurResource($user))->resolve(),
                'publications' => PublicationResource::collection($publications)->resolve(),
                'bloques' => $bloques,
            ],
        ]);
    }

    /**
     * Met à jour le profil (bio, avatar, identité). Accepte multipart/form-data.
     */
    public function updateProfil(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nom' => ['sometimes', 'required', 'string', 'max:100'],
            'prenom' => ['sometimes', 'required', 'string', 'max:100'],
            'telephone' => ['nullable', 'string', 'max:30'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'locale' => ['nullable', Rule::in(['fr', 'en'])],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_avatar' => ['nullable', 'boolean'],
        ]);

        $user = $request->user();
        $attributs = [];

        foreach (['nom', 'prenom', 'telephone', 'bio', 'locale'] as $champ) {
            if (array_key_exists($champ, $data)) {
                $attributs[$champ] = $data[$champ];
            }
        }

        if ($request->boolean('remove_avatar') && $user->avatar_path) {
            $this->fichiers->supprimer($user->avatar_path);
            $attributs['avatar_path'] = null;
        }

        if ($request->hasFile('avatar')) {
            $nouveauChemin = $this->fichiers->enregistrer($request->file('avatar'), 'avatars');

            if ($user->avatar_path) {
                $this->fichiers->supprimer($user->avatar_path);
            }

            $attributs['avatar_path'] = $nouveauChemin;
        }

        $user->update($attributs);

        if (isset($data['locale'])) {
            $user->parametre()->updateOrCreate(
                ['id_utilisateur' => $user->id_utilisateur],
                ['langue' => $data['locale']],
            );
        }

        $user->load(['ville', 'quartier', 'parametre']);

        return response()->json([
            'data' => (new UtilisateurResource($user))->resolve(),
        ]);
    }

    public function updateLocalisation(Request $request): JsonResponse
    {
        $data = $request->validate([
            'id_ville' => [
                'required',
                'integer',
                Rule::exists('ville', 'id_ville')->where('actif', true),
            ],
            'id_quartier' => [
                'nullable',
                'integer',
                Rule::exists('quartier', 'id_quartier')->where('actif', true),
            ],
        ]);

        $ville = Ville::query()->findOrFail($data['id_ville']);
        $quartier = null;

        if (! empty($data['id_quartier'])) {
            $quartier = Quartier::query()
                ->where('id_ville', $ville->id_ville)
                ->where('actif', true)
                ->find($data['id_quartier']);

            if ($quartier === null) {
                throw ValidationException::withMessages([
                    'id_quartier' => __('interface.quartier_invalide'),
                ]);
            }
        }

        $latitude = $quartier?->centroid_lat ?? $ville->latitude;
        $longitude = $quartier?->centroid_lng ?? $ville->longitude;

        $user = $request->user();
        $user->update([
            'id_ville' => $ville->id_ville,
            'id_quartier' => $quartier?->id_quartier,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'geohash' => ($latitude !== null && $longitude !== null)
                ? Geohash::encode((float) $latitude, (float) $longitude, 7)
                : null,
        ]);

        $user->load(['ville', 'quartier', 'parametre']);

        return response()->json([
            'data' => (new UtilisateurResource($user))->resolve(),
        ]);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $request->user()->update([
            'mot_de_passe' => Hash::make($data['password']),
        ]);

        return response()->json(['statut' => 'ok']);
    }

    public function updateLocale(Request $request): JsonResponse
    {
        $data = $request->validate([
            'locale' => ['required', Rule::in(['fr', 'en'])],
        ]);

        $user = $request->user();
        $user->update(['locale' => $data['locale']]);

        $user->parametre()->updateOrCreate(
            ['id_utilisateur' => $user->id_utilisateur],
            ['langue' => $data['locale']],
        );

        $user->load(['ville', 'quartier', 'parametre']);

        return response()->json([
            'data' => (new UtilisateurResource($user))->resolve(),
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        if ($user->avatar_path) {
            $this->fichiers->supprimer($user->avatar_path);
        }

        $user->tokens()->delete();
        $user->delete();

        return response()->json(null, 204);
    }
}
