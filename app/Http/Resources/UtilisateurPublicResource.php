<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Profil public d'un voisin : aucune donnée privée (courriel, téléphone,
 * position exacte ou paramètres).
 */
class UtilisateurPublicResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id_utilisateur,
            'nom' => $this->nom,
            'prenom' => $this->prenom,
            'bio' => $this->bio,
            'avatar_path' => $this->avatar_path,
            'avatar_url' => $this->avatarUrl(),
            'fiabilite' => $this->fiabilite,
            'ville' => $this->whenLoaded('ville', fn () => $this->ville ? [
                'id' => $this->ville->id_ville,
                'nom_fr' => $this->ville->nom_fr,
                'nom_en' => $this->ville->nom_en,
            ] : null),
            'quartier' => $this->whenLoaded('quartier', fn () => $this->quartier ? [
                'id' => $this->quartier->id_quartier,
                'nom_fr' => $this->quartier->nom_fr,
                'nom_en' => $this->quartier->nom_en,
            ] : null),
        ];
    }
}
