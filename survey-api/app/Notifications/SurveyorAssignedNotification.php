<?php

namespace App\Notifications;

use App\Models\Claim;
use App\Models\Client;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\File;

class SurveyorAssignedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Client $client,
        public Claim $claim,
        public User $surveyor,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toDatabase(object $notifiable): array
    {
        $subType = $this->claim->sub_type ?? 'general';
        $type = match ($subType) {
            'no_claim', 'no_claims' => 'no_claims',
            'knock_for_knock' => 'knock_for_knock',
            'auto_plus' => 'auto_plus',
            default => 'general_claims',
        };

        return [
            'notification_type' => 'survey_assignment',
            'title' => 'Client assigned to you',
            'message' => "{$this->client->c_name} has been assigned to you.",
            'client_id' => $this->client->id,
            'client_name' => $this->client->c_name,
            'claim_id' => $this->claim->id,
            'claim_sub_type' => $subType,
            'type' => $type,
            'policy_no' => $this->claim->ac ?? null,
            'insured_name' => $this->client->c_name,
            'deputation_date' => optional($this->claim->deputation_date)->toDateString(),
            'deputation_time' => $this->claim->deputation_time,
            'surveyor_name' => $this->surveyor->name,
            'route' => '/general-claims',
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $pdfPath = storage_path('app/public/clientdocuments/33/policy.pdf');

        $mail = (new MailMessage)
            ->from('superadmin@gmail.com', config('app.name'))
            ->subject(config('app.name') . ' SURVEYOR APPOINTMENT')
            ->view('emails.surveyor-appointment', [
                'client' => $this->client,
                'claim' => $this->claim,
                'surveyor' => $this->surveyor,
                'companyName' => config('app.name'),
                'contactEmail' => 'superadmin@gmail.com',
            ]);

        if (File::exists($pdfPath)) {
            $mail->attach($pdfPath, [
                'as' => 'test-surveyor-appointment.pdf',
                'mime' => 'application/pdf',
            ]);
        }

        return $mail;
    }
}
