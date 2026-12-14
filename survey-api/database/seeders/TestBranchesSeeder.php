<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * TEST DATA ONLY: Head Office (Kathmandu) + 4 other major-city branches, each with one branch_office user
 * (password: "password"). The existing super admin is attached to the Head Office when it has no branch.
 * Idempotent: matched by branch_code / email.
 */
class TestBranchesSeeder extends Seeder
{
    public const BRANCHES = [
        ['101', 'Head Office', 'Head Office - Kathmandu', 'Bagmati', 'Kathmandu', 'kathmandu'],
        ['102', 'Branch Office', 'Pokhara Branch', 'Gandaki', 'Kaski', 'pokhara'],
        ['103', 'Branch Office', 'Biratnagar Branch', 'Koshi', 'Morang', 'biratnagar'],
        ['104', 'Branch Office', 'Birgunj Branch', 'Madhesh', 'Parsa', 'birgunj'],
        ['105', 'Branch Office', 'Butwal Branch', 'Lumbini', 'Rupandehi', 'butwal'],
    ];

    public static function superAdminIds(): array
    {
        return DB::table('model_has_roles')->join('roles', 'roles.id', '=', 'role_id')
            ->where('roles.name', 'super_admin')->pluck('model_id')->all();
    }

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command->error('Refusing to seed test branches in production.');
            return;
        }

        DB::table('branch_types')->insertOrIgnore([['name' => 'Head Office']]);
        $role = DB::table('roles')->where('name', 'branch_office')->first();

        foreach (self::BRANCHES as [$code, $type, $name, $provinceName, $districtName, $slug]) {
            $district = DB::table('districts')->where('name', $districtName)->first();
            $branch = Branch::updateOrCreate(['branch_code' => $code], [
                'type_of_branch' => $type,
                'branch_name_english' => $name,
                'province' => $district?->province_id,
                'district' => $district?->id,
                'disabled' => false,
            ]);

            $user = User::firstOrCreate(['email' => "branch.$slug@test.local"], [
                'name' => $name . ' User',
                'password' => Hash::make('password'),
                'branch_id' => $branch->id,
                'branch_code' => $code,
            ]);
            if ($role && !$user->roles->contains('id', $role->id)) $user->roles()->attach($role->id, ['model_type' => User::class]);
        }

        $hq = Branch::where('branch_code', '101')->first();
        User::whereIn('id', self::superAdminIds())->update(['branch_id' => $hq->id, 'branch_code' => '101']);
        $this->command->info('Test branches ready: ' . implode(', ', array_column(self::BRANCHES, 0)));
    }
}
