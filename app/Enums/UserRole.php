<?php

namespace App\Enums;

/** Roles del panel (ADR-0003). Permisos detallados: WP-04. */
enum UserRole: string
{
    case Admin = 'admin';
    case Designer = 'designer';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Designer => 'Designer',
        };
    }
}
