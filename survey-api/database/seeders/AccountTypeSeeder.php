<?php

namespace Database\Seeders;

use App\Models\Account\AccountType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AccountTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $types = ['Income', 'Expenses', 'Assets', 'Liabilities', 'Equity'];
        foreach($types as $type) {
            AccountType::create([
                'name' => $type,
                'slug' => Str::slug($type),
                'status' => 1
            ]);
        }
        $this->command?->info('Account Types seeded successfully.');
    }
}
