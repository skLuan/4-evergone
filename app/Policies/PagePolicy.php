<?php

namespace App\Policies;

use App\Models\Page;
use App\Models\User;

/**
 * Los diseñadores crean y editan; publicar, despublicar y borrar es de admin (ADR-0003, ADR-0014).
 * Guardar no cambia el sitio público (Page::saveContent), por eso update() es de ambos roles.
 */
class PagePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Page $page): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Page $page): bool
    {
        return true;
    }

    public function publish(User $user, Page $page): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Page $page): bool
    {
        return $user->isAdmin();
    }

    public function deleteAny(User $user): bool
    {
        return $user->isAdmin();
    }
}
