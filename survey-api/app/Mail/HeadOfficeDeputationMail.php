<?php

namespace App\Mail;

use App\Models\Claim;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class HeadOfficeDeputationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Claim $claim,
        public User $surveyor,
        public User $deputedBy,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: config('mail.from.address'),
            to: config('app.head_office_email'),
            subject: 'Surveyor Deputation Notice',
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.headoffice-deputation');
    }
}
