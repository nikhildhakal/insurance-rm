<?php

namespace Database\Seeders;

use App\Models\Account\AccountSubType;
use App\Models\Account\ChartOfAccount;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ChartOfAccountsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $subtypes = [
            [
                'user_id' => 1,
                'account_type_id' => 1,
                'code' => 'A.1',
                'name' => 'Bank Interest'
            ],
            [
                'user_id' => 1,
                'account_type_id' => 1,
                'code' => 'A.2',
                'name' => 'Other'
            ],
            [
                'user_id' => 1,
                'account_type_id' => 2,
                'code' => 'B.1',
                'name' => 'Personnel'
            ],
            [
                'user_id' => 1,
                'account_type_id' => 2,
                'code' => 'B.2',
                'name' => 'Travel & Transportation'
            ],
            [
                'user_id' => 1,
                'account_type_id' => 3,
                'code' => 'C.1',
                'name' => 'Bank Account'
            ],
            [
                'user_id' => 1,
                'account_type_id' => 3,
                'code' => 'C.2',
                'name' => 'Petty Cash'
            ],
            [
                'user_id' => 1,
                'account_type_id' => 3,
                'code' => 'C.3',
                'name' => 'Goods & Services'
            ],
            [
                'user_id' => 1,
                'account_type_id' => 3,
                'code' => 'C.4',
                'name' => 'Accounts Receivable'
            ],
            [
                'user_id' => 1,
                'account_type_id' => 4,
                'code' => 'D.1',
                'name' => 'TDS Account'
            ],
            [
                'user_id' => 1,
                'account_type_id' => 4,
                'code' => 'D.2',
                'name' => 'Accounts Payable'
            ],
            [
                'user_id' => 1,
                'account_type_id' => 4,
                'code' => 'D.3',
                'name' => 'Accrued Expenses'
            ]
        ];
        $ids = [];
        foreach($subtypes as $i => $type) {
            $ids[$i + 1] = AccountSubType::firstOrCreate(['code' => $type['code']], $type)->id;
        }
        $this->command?->info('Account Sub-Types seeded successfully.');

        $coa = [
            [
                'user_id' => 1,
                'account_sub_type_id' => 1,
                'code' => 'A1',
                'budget_code' => 'N/A',
                'account_name' => 'Bank Interest',
            ],
            [
                'user_id' => 1,
                'account_sub_type_id' => 3,
                'code' => 'B1',
                'budget_code' => 'A1.1',
                'account_name' => 'Staff Cost',
            ],
            [
                'user_id' => 1,
                'account_sub_type_id' => 3,
                'code' => 'B2',
                'budget_code' => 'A1.2',
                'account_name' => 'Admin & Finance Officer',
            ],
            [
                'user_id' => 1,
                'account_sub_type_id' => 5,
                'code' => 'C1',
                'budget_code' => 'A1.3',
                'account_name' => 'Bank A/C',
            ]
        ];
        foreach ($coa as $value) {
            $value['account_sub_type_id'] = $ids[$value['account_sub_type_id']];
            ChartOfAccount::firstOrCreate(['code' => $value['code']], $value);
        }

        $this->command?->info('Chart of accounts seeded successfully.');
    }
}
