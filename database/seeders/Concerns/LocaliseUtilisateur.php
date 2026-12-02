<?php

namespace Database\Seeders\Concerns;

use App\Models\Quartier;
use App\Models\User;
use App\Models\Ville;
use App\Support\Geohash;

/**
 * Rattache un utilisateur à une ville et, si possible, à un quartier existant.
 * Utilisé par les seeders de démonstration et d'administration.
 */
trait LocaliseUtilisateur
{
    private function localiser(User $utilisateur, string $nomVille, ?string $nomQuartier): void
    {
        $ville = Ville::query()->where('nom_fr', $nomVille)->first();

        if ($ville === null) {
            return;
        }

        $quartier = $nomQuartier !== null
            ? Quartier::query()
                ->where('id_ville', $ville->id_ville)
                ->where('nom_fr', $nomQuartier)
                ->first()
            : null;

        $latitude = $quartier?->centroid_lat ?? $ville->latitude;
        $longitude = $quartier?->centroid_lng ?? $ville->longitude;

        $utilisateur->forceFill([
            'id_ville' => $ville->id_ville,
            'id_quartier' => $quartier?->id_quartier,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'geohash' => ($latitude !== null && $longitude !== null)
                ? Geohash::encode((float) $latitude, (float) $longitude, 7)
                : null,
        ])->save();
    }
}
