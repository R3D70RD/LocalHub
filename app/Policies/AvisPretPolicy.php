<?php

namespace App\Policies;

use App\Models\Pret;
use App\Models\User;

class AvisPretPolicy
{
    /**
     * Seul un participant du prêt peut laisser un avis. Les autres conditions
     * (prêt retourné, unicité) restent vérifiées par `AvisPretService`.
     */
    public function create(User $user, Pret $pret): bool
    {
        return in_array((int) $user->id_utilisateur, [
            (int) $pret->id_proprietaire,
            (int) $pret->id_emprunteur,
        ], true);
    }
}
