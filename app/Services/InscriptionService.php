<?php

namespace App\Services;

use App\Models\ParametreUtilisateur;
use App\Models\Quartier;
use App\Models\User;
use App\Models\Ville;
use App\Support\Geohash;
use Illuminate\Validation\ValidationException;

class InscriptionService
{
    /**
     * Crée un compte utilisateur et ses paramètres par défaut.
     *
     * Le contrôle reCAPTCHA reste du ressort du contrôleur Web : l'API mobile
     * applique sa propre protection sans dépendre du formulaire HTML.
     *
     * @param  array<string, mixed>  $donnees
     */
    public function creer(array $donnees, ?string $locale = null): User
    {
        $ville = Ville::query()->findOrFail($donnees['id_ville']);
        $quartier = null;

        if (! empty($donnees['id_quartier'])) {
            $quartier = Quartier::query()
                ->where('id_ville', $ville->id_ville)
                ->find($donnees['id_quartier']);

            if ($quartier === null) {
                throw ValidationException::withMessages([
                    'id_quartier' => 'Ce quartier n’appartient pas à la ville choisie.',
                ]);
            }
        }

        $latitude = $quartier?->centroid_lat ?? $ville->latitude;
        $longitude = $quartier?->centroid_lng ?? $ville->longitude;
        $langue = in_array($locale, ['fr', 'en'], true) ? $locale : app()->getLocale();

        $user = User::create([
            'nom' => $donnees['nom'],
            'prenom' => $donnees['prenom'],
            'courriel' => $donnees['courriel'],
            'telephone' => $donnees['telephone'] ?? null,
            'bio' => $donnees['bio'] ?? null,
            'mot_de_passe' => $donnees['mot_de_passe'],
            'id_ville' => $ville->id_ville,
            'id_quartier' => $quartier?->id_quartier,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'geohash' => ($latitude !== null && $longitude !== null)
                ? Geohash::encode((float) $latitude, (float) $longitude, 7)
                : null,
            'locale' => $langue,
        ]);

        ParametreUtilisateur::create([
            'id_utilisateur' => $user->id_utilisateur,
            'portee_defaut' => 'quartier',
            'afficher_position' => 'quartier',
            'notifications_actives' => true,
            'langue' => $langue,
        ]);

        return $user;
    }
}
