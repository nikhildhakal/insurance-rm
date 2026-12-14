<?php

namespace App\Notifications;

use App\Models\SupportTicket;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class SupportTicketResolvedNotification extends Notification
{
    use Queueable;

    public function __construct(public SupportTicket $ticket)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'support_ticket_resolved',
            'ticket_id' => $this->ticket->id,
            'ticket_number' => $this->ticket->ticket_number,
            'subject' => $this->ticket->subject,
            'title' => 'Support ticket resolved',
            'message' => $this->ticket->resolved_message ?: 'Your issue has been resolved. Thank you for your feedback.',
            'route' => '/support/report-issue',
            'url' => rtrim(config('app.frontend_url'), '/') . '/support/report-issue',
        ];
    }
}
