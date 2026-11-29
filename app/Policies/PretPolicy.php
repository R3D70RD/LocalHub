<?php

namespace App\Policies;

use App\Models\Pret;
use App\Models\User;

class PretPolicy
{
    public function view(User $user, Pret $pret): bool
    {
        return $this->participe($user, $pret) || $user->role === User::ROLE_MANAGER;
    }

    public function update(User $user, Pret $pret): bool
    {
        return $this->view($user, $pret);
    }

    private function participe(User $user, Pret $pret): bool
    {
        return in_array((int) $user->id_utilisateur, [
            (int) $pret->id_proprietaire,
            (int) $pret->id_emprunteur,
        ], true);
    }
}
