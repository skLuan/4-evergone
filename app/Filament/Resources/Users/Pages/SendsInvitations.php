<?php

namespace App\Filament\Resources\Users\Pages;

use App\Models\User;
use Filament\Notifications\Notification;
use Throwable;

trait SendsInvitations
{
    /** Si el correo falla, el usuario queda creado y el admin ve qué hacer. */
    private function invite(User $user): void
    {
        try {
            $user->sendInvitation();
        } catch (Throwable $exception) {
            report($exception);

            Notification::make()
                ->danger()
                ->title('The invitation email was not sent')
                ->body('Check the mail settings and send it again, or set a password for this user.')
                ->persistent()
                ->send();

            return;
        }

        Notification::make()->success()->title("Invitation sent to {$user->email}")->send();
    }
}
