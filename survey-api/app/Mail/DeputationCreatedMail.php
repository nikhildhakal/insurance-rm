<?php

namespace App\Mail;

use App\Models\Client;
use App\Models\Claim;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DeputationCreatedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Client $client,
        public Claim $claim,
        public User $surveyor,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Deputation Created');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.deputation-created');
    }
}
