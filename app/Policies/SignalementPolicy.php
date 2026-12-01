<?php

namespace App\Policies;

use App\Models\Signalement;
use App\Models\User;

class SignalementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === User::ROLE_MANAGER;
    }

    public function view(User $user, Signalement $signalement): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Signalement $signalement): bool
    {
        return $this->viewAny($user);
    }
}
