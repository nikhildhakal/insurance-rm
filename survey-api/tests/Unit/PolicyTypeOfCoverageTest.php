<?php

namespace Tests\Unit;

use App\Models\Policy;
use PHPUnit\Framework\TestCase;

class PolicyTypeOfCoverageTest extends TestCase
{
    public function test_it_reads_the_coverage_type_from_policy_data(): void
    {
        $this->assertSame('Comprehensive', Policy::typeOfCoverageFrom(['motorcycle_insurance_type' => 'Comprehensive']));
        $this->assertSame('Third Party', Policy::typeOfCoverageFrom([
            'motorcycle_insurance_type' => '',
            'motorcycle_insurance_type_1789' => 'Third Party',
        ]));
    }

    public function test_it_is_null_without_a_value(): void
    {
        $this->assertNull(Policy::typeOfCoverageFrom([]));
        $this->assertNull(Policy::typeOfCoverageFrom(['motorcycle_insurance_type' => null]));
        $this->assertNull(Policy::typeOfCoverageFrom(['type_of_coverage_1789' => 'Other']));
    }
}
