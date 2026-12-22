<?php

namespace App\Policies;

use App\Models\User;

/** Los usuarios del panel los gestiona solo el admin. */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, User $model): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, User $model): bool
    {
        return $user->isAdmin();
    }

    /** Nadie se borra a sí mismo: así siempre queda al menos un admin. */
    public function delete(User $user, User $model): bool
    {
        return $user->isAdmin() && ! $user->is($model);
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
