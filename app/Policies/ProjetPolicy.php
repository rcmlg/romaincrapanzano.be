<?php

namespace App\Policies;

use App\Enums\Statut;
use App\Models\Projet;
use App\Models\User;

class ProjetPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('projets.voir');
    }

    public function view(User $user, Projet $projet): bool
    {
        return $user->can('projets.voir');
    }

    public function create(User $user): bool
    {
        return $user->can('projets.creer');
    }

    public function update(User $user, Projet $projet): bool
    {
        return $user->can('projets.modifier')
            && ($projet->statut === Statut::Brouillon || $user->can('projets.publier'));
    }

    public function translate(User $user, Projet $projet): bool
    {
        if (! $user->can('projets.traduire')) {
            return false;
        }

        return $projet->statut === Statut::Brouillon
            || $user->can('projets.publier')
            || ! $user->can('projets.modifier');
    }

    public function publish(User $user, Projet $projet): bool
    {
        return $user->can('projets.publier');
    }

    public function delete(User $user, Projet $projet): bool
    {
        return $user->can('projets.supprimer');
    }

    public function managePhotos(User $user, Projet $projet): bool
    {
        return $user->can('photos.gerer') && $this->update($user, $projet);
    }
}
