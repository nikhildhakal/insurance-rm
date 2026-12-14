<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RegistrationApprovedNotification extends Notification
{
    use Queueable;

    public function __construct(public User $user)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your registration has been approved')
            ->greeting('Hello ' . $notifiable->name . ',')
            ->line('Good news — your account has been approved.')
            ->line('You can now log in and access the system normally.')
            ->action('Log In', rtrim(config('app.frontend_url'), '/') . '/login')
            ->line('Thank you for your patience.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'registration_approved',
            'user_id' => $this->user->id,
            'name' => $this->user->name,
            'email' => $this->user->email,
            'role' => $this->user->role,
            'title' => 'Registration approved',
            'message' => 'Your registration has been approved.',
            'url' => rtrim(config('app.frontend_url'), '/') . '/login',
        ];
    }
}
