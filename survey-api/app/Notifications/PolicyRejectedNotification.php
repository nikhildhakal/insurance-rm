<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PolicyRejectedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public int $policyId,
        public string $documentNo,
        public string $remarks,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'policy_rejected',
            'policy_id' => $this->policyId,
            'document_no' => $this->documentNo,
            'title' => 'Policy rejected',
            'message' => 'Policy ' . $this->documentNo . ' was rejected. Remarks: ' . $this->remarks,
            'route' => '/underwriting/policy',
            'query' => ['document_no' => $this->documentNo],
        ];
    }
}
