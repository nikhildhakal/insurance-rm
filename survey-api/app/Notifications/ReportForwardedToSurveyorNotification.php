<?php

namespace App\Notifications;

use App\Models\Claim;
use App\Models\Client;
use App\Models\ReportForward;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReportForwardedToSurveyorNotification extends Notification
{
    /**
     * @param array<int, string> $channels
     */
    public function __construct(
        public Client $client,
        public Claim $claim,
        public ReportForward $reportForward,
        public array $channels = ['database', 'mail'],
    ) {}

    public function via(object $notifiable): array
    {
        return $this->channels;
    }

    public function toDatabase(object $notifiable): array
    {
        $forwardedBy = $this->reportForward->forwardedByUser?->name ?? 'A team member';
        $assignedTo = $this->reportForward->assignedUser?->name;
        $assignedRole = $this->reportForward->assignedUser?->role;
        $message = "{$forwardedBy} forwarded your report for {$this->client->c_name}.";

        if ($assignedTo) {
            $message .= " Assigned to {$assignedTo}";
            if ($assignedRole) {
                $message .= " ({$assignedRole})";
            }
            $message .= '.';
        }

        if ($this->reportForward->remarks) {
            $message .= ' Remarks: ' . $this->reportForward->remarks;
        }

        return [
            'type' => 'report_forwarded',
            'title' => 'Report forwarded',
            'message' => $message,
            'client_id' => $this->client->id,
            'client_name' => $this->client->c_name,
            'claim_id' => $this->claim->id,
            'claim_no' => $this->claim->claim_no,
            'forward_date' => optional($this->reportForward->date)->toDateString(),
            'remarks' => $this->reportForward->remarks,
            'forwarded_by' => $forwardedBy,
            'assigned_to' => $assignedTo,
            'assigned_role' => $assignedRole,
            // 'route' => '/submitted-reports',
            'route' => '/current-reports',
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $forwardedBy = $this->reportForward->forwardedByUser?->name ?? 'A team member';
        $assignedTo = $this->reportForward->assignedUser?->name ?? 'N/A';
        $assignedRole = $this->reportForward->assignedUser?->role ?? 'N/A';

        $mail = (new MailMessage)
            ->subject('Report forwarded for ' . $this->client->c_name)
            ->greeting('Hello ' . ($notifiable->name ?? 'Surveyor'))
            ->line("{$forwardedBy} forwarded your report for {$this->client->c_name}.")
            ->line('Claim No: ' . ($this->claim->claim_no ?: '-'))
            ->line('Forwarded Date: ' . (optional($this->reportForward->date)->toDateString() ?: '-'))
            ->line('Assigned To: ' . $assignedTo)
            ->line('Assigned Role: ' . $assignedRole);

        if ($this->reportForward->remarks) {
            $mail->line('Remarks: ' . $this->reportForward->remarks);
        }

        // return $mail->action('Open Submitted Reports', url('/submitted-reports?client_id=' . $this->client->id));
        return $mail->action('Open Current Reports', url('/current-reports?claim_id=' . $this->claim->id));
    }
}
