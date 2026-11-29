<?php

namespace App\Policies;

use App\Models\Publication;
use App\Models\User;
use App\Services\FeedService;

class SuiviPolicy
{
    public function __construct(private readonly FeedService $feed) {}

    /**
     * On ne peut suivre qu'une publication réellement visible (statut et
     * périmètre géographique).
     */
    public function create(User $user, Publication $publication): bool
    {
        return $this->feed->peutVoir($user, $publication);
    }

    public function delete(User $user, Publication $publication): bool
    {
        return true;
    }
}
