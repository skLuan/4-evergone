<?php

namespace App\Policies;

use App\Models\Media;
use App\Models\User;

/**
 * Los diseñadores suben imágenes y editan el texto alternativo. Borrar o reemplazar un archivo
 * cambia páginas ya publicadas, así que es de admin (el reemplazo se bloquea en MediaForm).
 */
class MediaPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Media $media): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Media $media): bool
    {
        return true;
    }

    public function delete(User $user, Media $media): bool
    {
        return $user->isAdmin();
    }

    public function deleteAny(User $user): bool
    {
        return $user->isAdmin();
    }
}
