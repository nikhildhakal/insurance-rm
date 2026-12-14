<?php

namespace Tests\Unit;

use App\Mail\PolicyExpiryNoticeMail;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PolicyExpiryNoticeMailTest extends TestCase
{
    public function test_policy_expiry_notice_contains_subject_and_body(): void
    {
        Mail::fake();
        $mail = new PolicyExpiryNoticeMail('Policy expiry notice', 'Dear Sir/Madam, please renew your policy.');
        $mail->build();

        $this->assertSame('Policy expiry notice', $mail->subject);
        $this->assertSame('Dear Sir/Madam, please renew your policy.', $mail->bodyText);
    }
}
