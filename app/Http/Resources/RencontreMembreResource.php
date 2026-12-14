<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RencontreMembreResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id_rencontre_membre,
            'id_rencontre' => $this->id_rencontre,
            'statut' => $this->statut,
            'utilisateur' => [
                'id' => $this->utilisateur?->id_utilisateur,
                'nom' => $this->utilisateur?->nom,
                'prenom' => $this->utilisateur?->prenom,
                'avatar_path' => $this->utilisateur?->avatar_path,
                'avatar_url' => $this->utilisateur?->avatarUrl(),
            ],
            'cree_le' => $this->created_at?->toIso8601String(),
        ];
    }
}
