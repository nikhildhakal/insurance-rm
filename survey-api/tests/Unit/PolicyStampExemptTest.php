<?php

namespace Tests\Unit;

use App\Models\Policy;
use PHPUnit\Framework\TestCase;

class PolicyStampExemptTest extends TestCase
{
    public function test_ownership_transfers_carry_stamp_duty(): void
    {
        $this->assertFalse((new Policy(['policy_type' => 'ownership_transfer']))->isStampExempt());
        $this->assertFalse((new Policy([
            'policy_type' => 'endorsement',
            'endorsement_type' => 'ownership_transfer_endorsement',
        ]))->isStampExempt());
    }

    public function test_other_endorsements_refunds_and_cancellations_are_exempt(): void
    {
        foreach (['additional_endorsement', 'refund_endorsement', 'cancellation_endorsement', 'nil_endorsement'] as $type) {
            $this->assertTrue((new Policy(['policy_type' => 'endorsement', 'endorsement_type' => $type]))->isStampExempt(), $type);
        }
        $this->assertTrue((new Policy(['policy_type' => Policy::POLICY_TYPE_REFUND]))->isStampExempt());
        $this->assertTrue((new Policy(['policy_type' => Policy::POLICY_TYPE_ADDITIONAL]))->isStampExempt());
    }

    public function test_fresh_and_renewal_policies_carry_stamp_duty(): void
    {
        $this->assertFalse((new Policy(['policy_type' => Policy::POLICY_TYPE_FRESH]))->isStampExempt());
        $this->assertFalse((new Policy(['policy_type' => Policy::POLICY_TYPE_RENEWAL]))->isStampExempt());
    }
}
