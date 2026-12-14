<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('policy_rate_rules', function (Blueprint $table) {
            $table->string('row_type', 20)->default('field')->after('risk_description');
            $table->string('group_key')->nullable()->after('row_type');
        });

        DB::table('policy_rate_rules')
            ->select(['department_id', 'product_id'])
            ->distinct()
            ->get()
            ->each(function ($scope) {
                $groupKey = 'group_a';
                $now = now();

                DB::table('policy_rate_rules')
                    ->where('department_id', $scope->department_id)
                    ->where('product_id', $scope->product_id)
                    ->increment('sort_order');

                DB::table('policy_rate_rules')
                    ->where('department_id', $scope->department_id)
                    ->where('product_id', $scope->product_id)
                    ->update(['group_key' => $groupKey]);

                DB::table('policy_rate_rules')->insert([
                    'department_id' => $scope->department_id,
                    'product_id' => $scope->product_id,
                    'field_key' => "__group_a_{$scope->product_id}",
                    'risk_description' => 'Group A',
                    'row_type' => 'group',
                    'group_key' => $groupKey,
                    'rate' => null,
                    'rate_type' => 'percent',
                    'sort_order' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $lastOrder = DB::table('policy_rate_rules')
                    ->where('department_id', $scope->department_id)
                    ->where('product_id', $scope->product_id)
                    ->max('sort_order');

                DB::table('policy_rate_rules')->insert([
                    'department_id' => $scope->department_id,
                    'product_id' => $scope->product_id,
                    'field_key' => "__subtotal_a_{$scope->product_id}",
                    'risk_description' => 'Group A Subtotal',
                    'row_type' => 'subtotal',
                    'group_key' => $groupKey,
                    'rate' => null,
                    'rate_type' => 'percent',
                    'sort_order' => $lastOrder + 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            });
    }

    public function down(): void
    {
        DB::table('policy_rate_rules')->whereIn('row_type', ['group', 'subtotal'])->delete();

        Schema::table('policy_rate_rules', function (Blueprint $table) {
            $table->dropColumn(['row_type', 'group_key']);
        });
    }
};
