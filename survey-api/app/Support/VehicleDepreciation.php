<?php

namespace App\Support;

use Carbon\Carbon;

/** Motor renewal: reduces the sum insured by the vehicle's age since its B.S. registration date. */
class VehicleDepreciation
{
    /** Age limit in months => depreciation percent. Older vehicles are valued by mutual agreement. */
    private const BANDS = [6 => 5, 12 => 10, 24 => 20, 36 => 30, 48 => 40, 60 => 50];

    private const PRICE = 'declared_price_excluding_others_goods';

    /** 1 Baisakh 2040 B.S. */
    private const EPOCH = '1983-04-14';

    /** Days in each B.S. month, one digit per month as (days - 29), from 2040. */
    private const MONTHS = [
        '223222101011', '223321101011', '232321110012', '222322011011', '223222101011',
        '232321101011', '232321110012', '222322011011', '223222101011', '232321110011',
        '232321110102', '222322011011', '223222101011', '232321110011', '232321110102',
        '223222101011', '223231101011', '232321110012', '132321110102', '223222101011',
        '223321101011', '232321110012', '132322010102', '223222101011', '223321101011',
        '232321110012', '222322011002', '223222101011', '223321101011', '232321110012',
        '222322011011', '223222101011', '232321101011', '232321110012', '222322011011',
        '223222101011', '232321110011', '232321110102', '222322011011', '223222101011',
        '232321110011', '232321110102', '223222101011', '223222101011', '232321110012',
        '132321110102', '223222101011', '223222110111', '123312110111', '132321110111',
    ];

    public static function bsToAd(?string $bs): ?Carbon
    {
        if (!preg_match('/^(\d{4})[-\/](\d{1,2})[-\/](\d{1,2})$/', trim((string) $bs), $m)) {
            return null;
        }
        [, $year, $month, $day] = array_map('intval', $m);
        $months = self::MONTHS[$year - 2040] ?? null;
        if (!$months || $month < 1 || $month > 12 || $day < 1 || $day > 29 + (int) $months[$month - 1]) {
            return null;
        }
        $days = $day - 1;
        foreach (array_slice(self::MONTHS, 0, $year - 2040) as $past) {
            $days += 348 + array_sum(str_split($past));
        }
        $days += 29 * ($month - 1) + array_sum(str_split(substr($months, 0, $month - 1) ?: '0'));

        return Carbon::parse(self::EPOCH)->addDays($days);
    }

    /** @return array{0: array, 1: string} updated policy data and an explanation for staff */
    public static function apply(array $data, string $renewalDate): array
    {
        $registered = self::bsToAd($data['registration_date'] ?? null);
        if (!$registered && !empty($data['registration_date_ad'])) {
            $registered = Carbon::parse($data['registration_date_ad'])->startOfDay();
        }
        $on = Carbon::parse($renewalDate)->startOfDay();
        if (!$registered || $registered->gt($on)) {
            return [$data, 'Sum insured not depreciated: the vehicle registration date is missing or invalid.'];
        }
        $percent = null;
        foreach (self::BANDS as $months => $rate) {
            if ($on->lte($registered->copy()->addMonthsNoOverflow($months))) {
                $percent = $rate;
                break;
            }
        }
        if ($percent === null) {
            return [$data, 'Vehicle is above 5 years old: set the sum insured by mutual agreement after a physical survey/valuation.'];
        }

        // Only the vehicle's declared price depreciates; other property keeps its value.
        $number = fn ($key) => (float) str_replace(',', '', (string) ($data[$key] ?? 0));
        $before = $number(self::PRICE);
        if ($before <= 0) {
            return [$data, "Sum insured not depreciated: the vehicle's declared price is missing."];
        }
        $data[self::PRICE] = round($before * (100 - $percent) / 100, 2);
        $data['sum_insured'] = round($data[self::PRICE] + $number('declared_value_of_others_property'), 2);

        return [$data, sprintf(
            'Vehicle declared price depreciated by %d%% for vehicle age (registered %s): %s → %s. Total sum insured: %s.',
            $percent,
            $data['registration_date'] ?? $registered->toDateString(),
            number_format($before, 2),
            number_format($data[self::PRICE], 2),
            number_format($data['sum_insured'], 2),
        )];
    }
}
