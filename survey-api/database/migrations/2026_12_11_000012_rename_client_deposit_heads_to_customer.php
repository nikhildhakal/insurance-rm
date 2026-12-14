<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** "Client" is shown as "Customer": rename the seeded deposit heads, unless someone renamed them already. */
return new class extends Migration
{
    private const RENAMES = [
        'account_sub_types' => ['code' => 'D.13', 'column' => 'name', 'from' => 'Client Deposits', 'to' => 'Customer Deposits'],
        'chart_of_accounts' => ['code' => 'D13.01', 'column' => 'account_name', 'from' => 'Client Deposit', 'to' => 'Customer Deposit'],
    ];

    public function up(): void
    {
        $this->rename('from', 'to');
    }

    public function down(): void
    {
        $this->rename('to', 'from');
    }

    private function rename(string $from, string $to): void
    {
        foreach (self::RENAMES as $table => $rename) {
            $taken = DB::table($table)->where($rename['column'], $rename[$to])->exists();
            if ($taken) {
                continue; // names are unique; leave it if the new name is already used
            }
            DB::table($table)
                ->where('code', $rename['code'])
                ->where($rename['column'], $rename[$from])
                ->update([$rename['column'] => $rename[$to], 'updated_at' => now()]);
        }
    }
};
