<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RegistrationApprovalRequestedNotification extends Notification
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
        $roleLabel = str_replace('_', ' ', $this->user->role);
        $manageUrl = rtrim(config('app.frontend_url'), '/') . '/manage';

        return (new MailMessage)
            ->subject('Registration ready for approval')
            ->greeting('Hello ' . $notifiable->name . ',')
            ->line('A new ' . $roleLabel . ' registration has been verified and is waiting for approval.')
            ->line('**Name:** ' . $this->user->name)
            ->line('**Email:** ' . $this->user->email)
            ->line('**Phone:** ' . ($this->user->phone ?? '—'))
            ->action('Review Registrations', $manageUrl)
            ->line('Please review and approve the account when ready.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'registration_approval_requested',
            'user_id' => $this->user->id,
            'name' => $this->user->name,
            'email' => $this->user->email,
            'role' => $this->user->role,
            'title' => 'Registration ready for approval',
            'message' => $this->user->name . ' has verified their email and is waiting for approval.',
            'url' => rtrim(config('app.frontend_url'), '/') . '/manage',
        ];
    }
}
