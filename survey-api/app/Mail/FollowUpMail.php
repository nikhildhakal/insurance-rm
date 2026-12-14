<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class FollowUpMail extends Mailable
{
    use Queueable, SerializesModels;

    public $bodyText;

    public function __construct(public string $subjectTitle, string $bodyText, public string $surveyorEmail)
    {
        $this->bodyText = $bodyText;
    }

    public function build()
    {
        return $this->subject($this->subjectTitle)
            ->replyTo($this->surveyorEmail)
            ->text('emails.plain')
            ->with(['body' => $this->bodyText]);
    }
}
