<?php

namespace Tests\Unit;

use App\Support\PolicyWarranties;
use PHPUnit\Framework\TestCase;

class PolicyWarrantiesTest extends TestCase
{
    public function test_decodes_stored_json_text(): void
    {
        $this->assertSame(
            ['general_template' => 'Text', 'warranty_template_id' => 5],
            PolicyWarranties::normalize('{"general_template":"Text","warranty_template_id":5}'),
        );
    }

    public function test_empty_values_become_an_empty_array(): void
    {
        $this->assertSame([], PolicyWarranties::normalize('[]'));
        $this->assertSame([], PolicyWarranties::normalize(null));
        $this->assertSame([], PolicyWarranties::normalize(''));
        $this->assertSame([], PolicyWarranties::normalize('not json'));
    }

    public function test_unwraps_json_encoded_more_than_once(): void
    {
        $twice = json_encode(json_encode(['warranty_template' => 'Third Party']));

        $this->assertSame(['warranty_template' => 'Third Party'], PolicyWarranties::normalize($twice));
        $this->assertSame([], PolicyWarranties::normalize(json_encode('[]')));
    }

    public function test_drops_per_character_keys(): void
    {
        $damaged = '{"0":"[","1":"]","general_template":null,"warranty_template":"Third Party endorsement",'
            .'"warranty_template_id":5,"warranty_template_endorsement_codes":[2,3,4],"2":"{"}';

        $this->assertSame([
            'general_template' => null,
            'warranty_template' => 'Third Party endorsement',
            'warranty_template_id' => 5,
            'warranty_template_endorsement_codes' => [2, 3, 4],
        ], PolicyWarranties::normalize($damaged));
    }

    public function test_needs_repair_only_for_damaged_values(): void
    {
        $this->assertFalse(PolicyWarranties::needsRepair('[]'));
        $this->assertFalse(PolicyWarranties::needsRepair(json_encode(['general_template' => 'Text'])));
        $this->assertFalse(PolicyWarranties::needsRepair(null));
        $this->assertTrue(PolicyWarranties::needsRepair('{"0":"[","1":"]","general_template":"Text"}'));
        $this->assertTrue(PolicyWarranties::needsRepair(json_encode('[]')));
    }
}
