<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Invitación al panel. Va sin cola para poder avisar en pantalla si el correo falla. */
class UserInvitation extends Notification
{
    public function __construct(public string $url) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $minutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

        return (new MailMessage)
            ->subject('Your access to the '.config('site.name').' website editor')
            ->greeting("Hello {$notifiable->name},")
            ->line('An account was created for you to edit the '.config('site.name').' website. Choose a password to sign in.')
            ->action('Choose your password', $this->url)
            ->line("This link expires in {$minutes} minutes. After that, use \"Forgot password?\" on the sign-in page to get a new one.");
    }
}
