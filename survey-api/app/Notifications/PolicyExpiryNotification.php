<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class PolicyExpiryNotification extends Notification
{
    public function __construct(public int $policyId, public string $title, public string $message)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'policy_expiry',
            'policy_id' => $this->policyId,
            'title' => $this->title,
            'message' => $this->message,
            'route' => '/underwriting/policy-expiry',
        ];
    }
}
