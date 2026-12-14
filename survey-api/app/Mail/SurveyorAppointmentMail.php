<?php

namespace App\Mail;

use App\Models\Claim;
use App\Models\Client;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SurveyorAppointmentMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Client $client,
        public Claim $claim,
        public User $surveyor,
        public array $assignment = [],
        public string $uploadLink = '',
        public ?User $user = null
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new \Illuminate\Mail\Mailables\Address(
                config('mail.from.address'),
                config('mail.from.name')
            ),
            to: $this->surveyor->email,
            cc: [],
            subject: 'Surveyor Deputation - ' . ($this->claim->client->c_name ?? 'Claim'),
        );
    }

    public function content(): Content
    {


        return new Content(
            view: 'emails.surveyor-appointment',
            with: [
                'client' => $this->client,
                'claim' => $this->claim,
                'surveyor' => $this->surveyor,
                'assignment' => $this->assignment,
                'uploadLink' => $this->uploadLink,
                'user' => $this->user,
            ]
        );
    }
}
