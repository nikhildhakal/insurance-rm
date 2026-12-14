<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class RegistrationEmailVerificationNotification extends Notification
{
    public function __construct(public User $user) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = URL::temporarySignedRoute(
            'registration.verify-email',
            now()->addMinutes(60),
            [
                'id' => $this->user->id,
                'hash' => sha1($this->user->email),
            ],
            absolute: true,
        );

        return (new MailMessage)
            ->subject('Verify your email address')
            ->greeting('Hello ' . $notifiable->name . ',')
            ->line('Thanks for registering. Please verify your email address to continue the approval process.')
            ->action('Verify Email', $url)
            ->line('If you did not create this account, you can safely ignore this email.');
    }
}
