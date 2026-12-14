<?php

namespace App\Notifications;

use App\Models\Client;
use App\Models\StatusReport;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class StatusReportSubmittedNotification extends Notification
{
    use Queueable;

    public function __construct(public Client $client, public StatusReport $report, public string $surveyorName = '') {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'status_report',
            'title' => $this->client->c_name . ' claim status updated',
            'message' => trim('Surveyor: ' . ($this->surveyorName ?: 'Unknown') . ' | Report: ' . $this->report->title . ' | Date: ' . ($this->report->report_date?->toDateString() ?? '')),
            'client_id' => $this->client->id,
            'client_name' => $this->client->c_name,
            'surveyor_name' => $this->surveyorName,
            'claim_id' => $this->client->claims()->latest()->value('id'),
            'report_id' => $this->report->id,
            'report_date' => $this->report->report_date?->toDateString(),
            'route' => '/report-status',
        ];
    }
}
