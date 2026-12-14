<?php

namespace App\Services;

class InsuranceFeeCalculator
{
    public static function calculate(float $amount): float
    {
        return self::details($amount)['fee'];
    }

    public static function details(float $amount): array
    {
        $slabs = [
            [50000, 2500, 'Up to Rs. 50,000'],
            [150000, 5000, 'Rs. 50,001 to Rs. 1,50,000'],
            [200000, 6000, 'Rs. 1,50,001 to Rs. 2,00,000'],
            [300000, 6600, 'Rs. 2,00,001 to Rs. 3,00,000'],
            [500000, 7920, 'Rs. 3,00,001 to Rs. 5,00,000'],
            [1000000, 10840, 'Rs. 5,00,001 to Rs. 10,00,000'],
            [1500000, 13760, 'Rs. 10,00,001 to Rs. 15,00,000'],
            [2000000, 16680, 'Rs. 15,00,001 to Rs. 20,00,000'],
            [3000000, 22520, 'Rs. 20,00,001 to Rs. 30,00,000'],
            [4000000, 28360, 'Rs. 30,00,001 to Rs. 40,00,000'],
            [6000000, 34200, 'Rs. 40,00,001 to Rs. 60,00,000'],
        ];

        foreach ($slabs as [$max, $fee, $label]) {
            if ($amount <= $max) {
                return ['fee' => (float) $fee, 'label' => $label];
            }
        }

        return ['fee' => 40000.0, 'label' => 'Above Rs. 60,00,000'];
    }
}
