<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Profil complet de l'utilisateur authentifié (jamais exposé publiquement).
 */
class UtilisateurResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id_utilisateur,
            'nom' => $this->nom,
            'prenom' => $this->prenom,
            'courriel' => $this->courriel,
            'telephone' => $this->telephone,
            'bio' => $this->bio,
            'presentation' => $this->presentation,
            'locale' => $this->locale?->value,
            'role' => $this->role,
            'avatar_path' => $this->avatar_path,
            'avatar_url' => $this->avatarUrl(),
            'id_ville' => $this->id_ville,
            'id_quartier' => $this->id_quartier,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'geohash' => $this->geohash,
            'precision_pref' => $this->precision_pref?->value,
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
            'parametre' => $this->whenLoaded('parametre', fn () => $this->parametre ? [
                'portee_defaut' => $this->parametre->portee_defaut,
                'afficher_position' => $this->parametre->afficher_position,
                'notifications_actives' => $this->parametre->notifications_actives,
                'langue' => $this->parametre->langue,
            ] : null),
        ];
    }
}
