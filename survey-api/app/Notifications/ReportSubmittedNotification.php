<?php

namespace App\Notifications;

use App\Models\Claim;
use App\Models\Client;
use Illuminate\Notifications\Notification;

class ReportSubmittedNotification extends Notification
{
    public function __construct(public Client $client, public Claim $claim, public string $submittedBy = '') {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'report_submitted',
            'title' => 'Report submitted',
            'message' => trim(($this->submittedBy ?: 'A surveyor') . " submitted report for {$this->client->c_name}."),
            'client_id' => $this->client->id,
            'client_name' => $this->client->c_name,
            'claim_id' => $this->claim->id,
            'claim_no' => $this->claim->claim_no,
            'submitted_by' => $this->submittedBy,
            'route' => '/current-reports',
        ];
    }
}
