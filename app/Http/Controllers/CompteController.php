<?php

namespace App\Http\Controllers;

use App\Models\Quartier;
use App\Models\Ville;
use App\Services\StockageFichierService;
use App\Support\Geohash;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class CompteController extends Controller
{
    public function __construct(private readonly StockageFichierService $fichiers) {}

    public function show(Request $request): View
    {
        return view('account.show', [
            'user' => $request->user(),
            'publications' => $request->user()->publications()->latest('id_publication')->get(),
            'bloques' => $request->user()->blocages()->with('bloque')->get(),
            'villes' => Ville::query()
                ->with(['quartiers' => fn ($query) => $query->where('actif', true)->orderBy('nom_fr')])
                ->where('actif', true)
                ->orderBy('nom_fr')
                ->get(),
        ]);
    }

    /**
     * Met à jour la bio et la photo de profil.
     */
    public function updateProfil(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'bio' => ['nullable', 'string', 'max:1000'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_avatar' => ['nullable', 'boolean'],
        ]);

        $user = $request->user();
        $attributs = ['bio' => $data['bio'] ?? null];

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

        return back()->with('status', __('interface.profile_updated'));
    }

    /**
     * Permet de changer de ville ou de quartier après l'inscription.
     */
    public function updateLocalisation(Request $request): RedirectResponse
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

        $request->user()->update([
            'id_ville' => $ville->id_ville,
            'id_quartier' => $quartier?->id_quartier,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'geohash' => ($latitude !== null && $longitude !== null)
                ? Geohash::encode((float) $latitude, (float) $longitude, 7)
                : null,
        ]);

        return back()->with('status', __('interface.location_updated'));
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $request->user()->update([
            'mot_de_passe' => Hash::make($data['password']),
        ]);

        return back()->with('status', 'Mot de passe mis à jour.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        if ($user->avatar_path) {
            $this->fichiers->supprimer($user->avatar_path);
        }

        Auth::logout();
        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('publications.index')
            ->with('status', 'Compte supprimé.');
    }
}
