<?php

namespace App\Services\Accounting;

use App\Models\Account\TransactionEntry;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Voucher numbers: {PREFIX}-{Ymd}-{serial}, one series per prefix (voucher type code) and day.
 */
class VoucherNumber
{
    /** Next number for display only; nothing is reserved. */
    public function preview(string $prefix, string $date): string
    {
        return $this->format($prefix, $date, $this->maxIssuedSerial($prefix, $date) + 1);
    }

    /** Reserve the next number. Call inside a DB transaction. */
    public function reserve(string $prefix, string $date): string
    {
        $date = Carbon::parse($date)->toDateString();
        $key = ['prefix' => $prefix, 'voucher_date' => $date];

        DB::table('accounting_voucher_sequences')->insertOrIgnore($key + ['last_serial' => 0]);
        $sequence = DB::table('accounting_voucher_sequences')->where($key)->lockForUpdate()->first();

        $serial = max($this->maxIssuedSerial($prefix, $date) + 1, (int) $sequence->last_serial + 1);
        DB::table('accounting_voucher_sequences')->where($key)->update(['last_serial' => $serial]);

        return $this->format($prefix, $date, $serial);
    }

    private function maxIssuedSerial(string $prefix, string $date): int
    {
        $max = 0;

        TransactionEntry::withTrashed()
            ->where('voucher_no', 'like', $this->format($prefix, $date, null).'%')
            ->pluck('voucher_no')
            ->each(function (string $voucherNo) use (&$max) {
                if (preg_match('/-(\d+)$/', $voucherNo, $matches)) {
                    $max = max($max, (int) $matches[1]);
                }
            });

        return $max;
    }

    private function format(string $prefix, string $date, ?int $serial): string
    {
        $base = $prefix.'-'.Carbon::parse($date)->format('Ymd').'-';

        return $serial === null ? $base : $base.str_pad((string) $serial, 4, '0', STR_PAD_LEFT);
    }
}
