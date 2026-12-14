<?php

namespace Tests\Unit;

use App\Support\VehicleDepreciation;
use PHPUnit\Framework\TestCase;

class VehicleDepreciationTest extends TestCase
{
    public function test_converts_bs_to_ad(): void
    {
        $this->assertSame('2026-11-17', VehicleDepreciation::bsToAd('2083-08-01')->toDateString());
        $this->assertSame('2021-05-18', VehicleDepreciation::bsToAd('2078-02-04')->toDateString());
        $this->assertNull(VehicleDepreciation::bsToAd('2083-13-01'));
    }

    public function test_depreciates_by_age_band(): void
    {
        $data = ['registration_date' => '2083-08-01', 'declared_price_excluding_others_goods' => '150000'];

        foreach (['2027-05-17' => 142500, '2027-05-18' => 135000, '2029-11-17' => 105000, '2031-11-17' => 75000, '2031-11-18' => 150000] as $on => $expected) {
            [$result] = VehicleDepreciation::apply($data + ['declared_value_of_others_property' => 1000], $on);
            $this->assertEquals($expected, $result['declared_price_excluding_others_goods'], $on);
            $this->assertEquals(1000, $result['declared_value_of_others_property'], $on);
            if ($expected < 150000) {
                $this->assertEquals($expected + 1000, $result['sum_insured'], $on);
            }
        }
    }

    public function test_leaves_sum_insured_without_registration_date(): void
    {
        [$result, $note] = VehicleDepreciation::apply(['sum_insured' => 150000], '2027-01-01');

        $this->assertSame(150000, $result['sum_insured']);
        $this->assertStringContainsString('not depreciated', $note);
    }
}
