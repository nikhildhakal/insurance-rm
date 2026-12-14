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
            if (!Schema::hasColumn('policy_rate_rules', 'linked_field')) {
                $table->string('linked_field')->nullable()->after('field_key');
            }
        });

        foreach ([
            'as_per_cc_of_motor_cycle_basic_premium' => 'cubic_capacity_cc',
            'additional_premium_for_vehicle_years_old' => 'vehicle_age',
            'discount_on_voluntary_excess' => 'voluntary_excess',
            'no_claim_discount_for_years' => 'no_claim_year',
            'direct_discount' => 'direct_discount',
            'third_party_no_claim_discount' => 'no_claim_year',
            'driver_and_passenger_premium' => 'sum_insured',
            'rsd_of_sum_insured' => 'sum_insured',
            'sabotage_terrorism_sum_insured' => 'sum_insured',
            'rsd_terrorism_driver_passenger' => 'sum_insured',
            'first_12_lakhs_premium_as_per_cc_basis' => 'sum_insured',
            'remaining_sum_insureds_premium' => 'sum_insured',
            'premium_for_trailor' => 'sum_insured',
            'discount_on_basis_of_cc' => 'cubic_capacity_cc',
            'additional_premium_for_rented_personal_use' => 'private_hire',
            'towing_charge' => 'include_towing_charge',
            'third_party_liability_cc' => 'cubic_capacity_cc',
            'third_party_no_claim_discount' => 'no_claim_year',
            'driver_pa_premium' => 'total_number_of_seats',
            'insured_wife_unnamed_passenger_pa' => 'total_number_of_seats',
            'conductor_helper_pa' => 'total_number_of_seats',
            'rsd_terrorism_premium_of_sum_insured' => 'sum_insured',
            'terrorism_sum_insured' => 'sum_insured',
            'rsd_terrorism_driver_accident_insurance' => 'total_number_of_seats',
            'rsd_terrorism_insured_wife_passenger_pa' => 'total_number_of_seats',
            'rsd_terrorism_conductor_helper_pa' => 'total_number_of_seats',
            'ownership_transfer_charge' => 'ownership_transfer_charge',
        ] as $fieldKey => $linkedField) {
            DB::table('policy_rate_rules')
                ->where('field_key', $fieldKey)
                ->update(['linked_field' => $linkedField]);
        }
    }

    public function down(): void
    {
        Schema::table('policy_rate_rules', function (Blueprint $table) {
            if (Schema::hasColumn('policy_rate_rules', 'linked_field')) {
                $table->dropColumn('linked_field');
            }
        });
    }
};
