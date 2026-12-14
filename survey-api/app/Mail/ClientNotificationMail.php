<?php

namespace App\Mail;

use App\Models\Claim;
use App\Models\Client;
use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\SerializesModels;

class ClientNotificationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public $client,
        public $claim,
        public $surveyor,
        public string $uploadLink = '',
    ) {}
    public function envelope(): Envelope
    {
        return new Envelope(
            from: config('mail.from.address'),
            to: $this->client->email,
            subject: 'दावी दस्तावेज अपलोड - Claim Documentation',
        );
    }

    public function content(): Content
    {
      

        return new Content(
            view: 'emails.client-notification-nepali',
            with: [
                'client' => $this->client,
                'surveyor' => $this->surveyor,
                'uploadLink' => $this->uploadLink,
            ]
        );
    }
}
