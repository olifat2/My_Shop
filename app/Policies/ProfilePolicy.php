<?php

namespace App\Policies;

use App\Models\User;

class ProfilePolicy
{
    public function view(User $actor, User $profile): bool
    {
        return $actor->id === $profile->id || $actor->isAdmin();
    }

    public function update(User $actor, User $profile): bool
    {
        return $actor->id === $profile->id || $actor->isAdmin();
    }

    public function delete(User $actor, User $profile): bool
    {
        return $actor->id === $profile->id || $actor->isAdmin();
    }
}
