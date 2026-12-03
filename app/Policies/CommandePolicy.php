<?php

namespace App\Policies;

use App\Models\Commande;
use App\Models\User;

class CommandePolicy
{
    public function view(User $user, Commande $commande): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->client !== null
            && $commande->client_id === $user->client->id;
    }

    public function update(User $user, Commande $commande): bool
    {
        return $user->isAdmin();
    }

    public function cancel(User $user, Commande $commande): bool
    {
        return $user->isAdmin()
            || ($user->client !== null && $commande->client_id === $user->client->id);
    }
}
