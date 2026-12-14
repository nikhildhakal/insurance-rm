<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PolicyExpiryNoticeMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;
    public function __construct(public string $subjectTitle, public string $bodyText, public ?string $pdfPath = null) {}
    public function build()
    {
        $mail = $this->subject($this->subjectTitle)->text('emails.plain')->with(['body' => $this->bodyText]);
        if ($this->pdfPath) $mail->attach($this->pdfPath, ['as' => 'renewal-notice.pdf', 'mime' => 'application/pdf']);
        return $mail;
    }
}
