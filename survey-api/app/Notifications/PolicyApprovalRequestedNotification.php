<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PolicyApprovalRequestedNotification extends Notification
{
    use Queueable;

    public function __construct(public int $requestId, public string $requesterName, public string $documentNo, public float $amount)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'policy_approval_requested',
            'request_id' => $this->requestId,
            'title' => 'Policy approval requested',
            'message' => $this->requesterName . ' requested approval for ' . $this->documentNo . ' (premium ' . number_format($this->amount, 2) . ').',
            'route' => '/underwriting/policy-approvals',
        ];
    }
}
