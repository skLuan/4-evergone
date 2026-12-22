<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreateUser extends CreateRecord
{
    use SendsInvitations;

    protected static string $resource = UserResource::class;

    private bool $shouldInvite = false;

    /** Sin contraseña escrita: una aleatoria que nadie conoce y un correo para elegir la propia. */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->shouldInvite = blank($data['password'] ?? null);

        if ($this->shouldInvite) {
            $data['password'] = Str::random(40);
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        if ($this->shouldInvite) {
            $this->invite($this->getRecord());
        }
    }
}
