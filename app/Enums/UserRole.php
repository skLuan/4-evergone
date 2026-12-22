<?php

namespace App\Enums;

/** Roles del panel (ADR-0003). Permisos: app/Policies. */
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

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $role) => [$role->value => $role->label()])
            ->all();
    }
}
