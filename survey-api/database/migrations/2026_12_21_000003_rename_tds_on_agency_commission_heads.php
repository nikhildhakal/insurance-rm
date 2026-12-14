<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Rename the seeded per-class heads "{class} TDS on Agency Commission" to "TDS on {class} Agency Commission", unless renamed already. */
return new class extends Migration
{
    /** Class number => short name, matching PolicyAccountingSeeder. */
    private const CLASSES = [
        '01' => 'Motor',
        '02' => 'Property',
        '03' => 'Marine',
        '04' => 'Engineering',
        '05' => 'Aviation',
        '06' => 'Agriculture',
        '07' => 'Micro',
        '08' => 'Miscellaneous',
        '09' => 'Liability',
        '10' => 'Health',
    ];

    public function up(): void
    {
        $this->rename(false);
    }

    public function down(): void
    {
        $this->rename(true);
    }

    private function rename(bool $reverse): void
    {
        foreach (self::CLASSES as $number => $class) {
            $old = "{$class} TDS on Agency Commission";
            $new = "TDS on {$class} Agency Commission";
            [$from, $to] = $reverse ? [$new, $old] : [$old, $new];

            if (DB::table('chart_of_accounts')->where('account_name', $to)->exists()) {
                continue; // names are unique; leave it if the new name is already used
            }
            DB::table('chart_of_accounts')
                ->where('code', "D11.{$number}")
                ->where('account_name', $from)
                ->update(['account_name' => $to, 'updated_at' => now()]);
        }
    }
};
