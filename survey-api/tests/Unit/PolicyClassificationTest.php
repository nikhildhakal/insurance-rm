<?php

namespace Tests\Unit;

use App\Models\Policy;
use PHPUnit\Framework\TestCase;

class PolicyClassificationTest extends TestCase
{
    public function test_classification_defaults_and_fields_are_available(): void
    {
        $policy = new Policy();

        $this->assertSame(Policy::DOCUMENT_TYPE_DRAFT, $policy->document_type);
        $this->assertSame(Policy::POLICY_TYPE_FRESH, $policy->policy_type);
        $this->assertNull($policy->endorsement_type);
        $this->assertTrue($policy->isFillable('document_type'));
        $this->assertTrue($policy->isFillable('policy_type'));
        $this->assertTrue($policy->isFillable('endorsement_type'));
    }
}
