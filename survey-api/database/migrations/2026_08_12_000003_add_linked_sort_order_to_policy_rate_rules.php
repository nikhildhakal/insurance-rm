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
            if (!Schema::hasColumn('policy_rate_rules', 'linked_sort_order')) {
                $table->unsignedInteger('linked_sort_order')->nullable()->after('linked_field');
            }
        });

        $linkedSortOrders = [
            'year_of_manufacture' => 1,
            'cubic_capacity_cc' => 2,
            'total_number_of_seats' => 3,
            'no_claim_year' => 4,
            'declared_price_excluding_others_goods' => 5,
            'declared_value_of_others_property' => 6,
            'sum_insured' => 7,
            'voluntary_excess' => 8,
            'compulsory_excess' => 9,
            'ownership_transfer_charge' => 10,
        ];

        DB::table('policy_rate_rules')
            ->whereNull('linked_sort_order')
            ->orderBy('id')
            ->get()
            ->each(function ($row) use ($linkedSortOrders) {
                $sortOrder = $linkedSortOrders[$row->linked_field] ?? null;

                if ($sortOrder) {
                    DB::table('policy_rate_rules')
                        ->where('id', $row->id)
                        ->update(['linked_sort_order' => $sortOrder]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('policy_rate_rules', function (Blueprint $table) {
            if (Schema::hasColumn('policy_rate_rules', 'linked_sort_order')) {
                $table->dropColumn('linked_sort_order');
            }
        });
    }
};
