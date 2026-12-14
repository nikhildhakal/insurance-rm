<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/** AD to BS (Nepali) date conversion. Table covers BS 2070-2090 (AD 2013-04-14 to 2034-04-13). */
class NepaliDate
{
    private const EPOCH_AD = '2013-04-14'; // BS 2070-01-01
    private const MONTHS = [
        2070 => [31,31,31,32,31,31,29,30,30,29,30,30],
        2071 => [31,31,32,31,31,31,30,29,30,29,30,30],
        2072 => [31,32,31,32,31,30,30,29,30,29,30,30],
        2073 => [31,32,31,32,31,30,30,30,29,29,30,31],
        2074 => [31,31,31,32,31,31,30,29,30,29,30,30],
        2075 => [31,31,32,31,31,31,30,29,30,29,30,30],
        2076 => [31,32,31,32,31,30,30,30,29,29,30,30],
        2077 => [31,32,31,32,31,30,30,30,29,30,29,31],
        2078 => [31,31,31,32,31,31,30,29,30,29,30,30],
        2079 => [31,31,32,31,31,31,30,29,30,29,30,30],
        2080 => [31,32,31,32,31,30,30,30,29,29,30,30],
        2081 => [31,32,31,32,31,30,30,30,29,30,29,31],
        2082 => [31,31,32,31,31,31,30,29,30,29,30,30],
        2083 => [31,31,32,31,31,31,30,29,30,29,30,30],
        2084 => [31,32,31,32,31,30,30,30,29,29,30,31],
        2085 => [30,32,31,32,31,30,30,30,29,30,29,31],
        2086 => [31,31,32,31,31,31,30,29,30,29,30,30],
        2087 => [31,31,32,31,31,31,30,30,29,30,30,30],
        2088 => [30,31,32,32,30,31,30,30,29,30,30,30],
        2089 => [30,32,31,32,31,30,30,30,29,30,30,30],
        2090 => [30,32,31,32,31,30,30,30,29,30,30,30],
    ];
    private const DIGITS = ['0' => '०', '1' => '१', '2' => '२', '3' => '३', '4' => '४', '5' => '५', '6' => '६', '7' => '७', '8' => '८', '9' => '९'];

    /** @return array{0:int,1:int,2:int}|null [year, month, day] */
    public static function fromAd(mixed $date): ?array
    {
        if (!$date) {
            return null;
        }
        $days = Carbon::parse(self::EPOCH_AD)->startOfDay()->diffInDays(Carbon::parse($date)->startOfDay(), false);
        if ($days < 0) {
            return null;
        }
        foreach (self::MONTHS as $year => $months) {
            if ($days >= array_sum($months)) {
                $days -= array_sum($months);
                continue;
            }
            foreach ($months as $index => $monthDays) {
                if ($days < $monthDays) {
                    return [$year, $index + 1, (int) $days + 1];
                }
                $days -= $monthDays;
            }
        }

        return null;
    }

    /** dd/mm/yyyy in BS, or null when out of range. */
    public static function format(mixed $date): ?string
    {
        $bs = self::fromAd($date);

        return $bs ? sprintf('%02d/%02d/%04d', $bs[2], $bs[1], $bs[0]) : null;
    }

    public static function digits(string $value): string
    {
        return strtr($value, self::DIGITS);
    }
}
