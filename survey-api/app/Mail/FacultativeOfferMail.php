<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;

class FacultativeOfferMail extends Mailable
{
    public function __construct(public string $subjectTitle, public string $bodyText, public ?string $pdfData = null) {}

    public function build()
    {
        $mail = $this->subject($this->subjectTitle)
            ->text('emails.plain')
            ->with(['body' => $this->bodyText]);
        if ($this->pdfData) {
            $mail->attachData($this->pdfData, 'facultative-offer.pdf', ['mime' => 'application/pdf']);
        }
        return $mail;
    }
}
