<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\User;

class ApprovalLimitSeeder extends Seeder
{
    public function run(): void
    {
        $map = [
            'in_house_surveyor' => 50000,
            'checker' => 150000,
            'verifier' => 250000,
            'approver' => 500000,
        ];

        foreach ($map as $role => $limit) {
            User::whereHas('roles', fn($q) => $q->where('name', $role))->update(['approval_limit' => $limit]);
        }

        // Create surveyor_limits entries for surveyors
        $claimTypeIds = DB::table('claim_types')->pluck('id')->all();
        $surveyors = User::whereHas('roles', fn($q) => $q->where('name', 'surveyor'))->get();

        foreach ($surveyors as $s) {
            foreach ($claimTypeIds as $ct) {
                $from = rand(50000, 150000);
                $to = $from + rand(50000, 100000);

                DB::table('surveyor_limits')->updateOrInsert(
                    ['user_id' => $s->id, 'claim_type_id' => $ct],
                    ['limit_from' => $from, 'limit_to' => $to, 'updated_at' => now(), 'created_at' => now()]
                );
            }
        }
    }
}
