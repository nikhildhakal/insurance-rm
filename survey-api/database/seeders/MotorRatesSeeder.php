<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\PolicyRateRule;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class MotorRatesSeeder extends Seeder
{
    public function run(): void
    {
        $department = Department::where('name', 'Motor Insurance')->firstOrFail();

        $this->seedMotorcycleRates($department);

        $this->seedRates($department, 'Private Vehicle  Insurance Policy', [
            ['first_12_lakhs_premium_as_per_cc_basis', 'First {12} lakhs premium as per cc basis {1}', 1.75, 1, 'sum_insured'],
            ['remaining_sum_insureds_premium', 'Remaining Sum Insureds {13} Premium {1}', 1.12, 2, 'sum_insured'],
            ['premium_for_trailor', 'Premium for trailor @ {1} %', 1.25, 3, 'sum_insured'],
            ['discount_on_basis_of_cc', 'Disccount on basis of CC {18}', null, 4, 'cubic_capacity_cc'],
            ['subtotal_own_damage_base', 'Subtotal', null, 5, 'sum_insured'],
            ['additional_premium_for_vehicle_years_old', 'Additional Premium for vehicle {4} years old @ {1} %', 10, 6, 'vehicle_age'],
            ['subtotal_after_vehicle_age', 'Subtotal', null, 7, 'sum_insured'],
            ['additional_premium_for_rented_personal_use', 'Additional Premium for vehicle rented for personal use at {1}%', 10, 8, 'private_hire'],
            ['subtotal_after_rented_personal_use', 'Subtotal', null, 9, 'sum_insured'],
            ['discount_on_voluntary_excess', '{1} % Discount on Voluntary Excess of Rs {3}', 1.25, 10, 'voluntary_excess'],
            ['subtotal_after_voluntary_excess', 'Subtotal', null, 11, 'sum_insured'],
            ['no_claim_discount_for_years', 'Less: {1} % No Claim Discount for {5} years', null, 12, 'no_claim_year'],
            ['subtotal_after_no_claim_discount', 'Subtotal', null, 13, 'sum_insured'],
            ['direct_discount', 'Direct Discount {1}%', 2.5, 14, 'direct_discount'],
            ['subtotal_after_direct_discount', 'Subtotal', null, 15, 'sum_insured'],
            ['minimum_premium', 'Minimum Premium', null, 16, 'sum_insured'],
            ['subtotal_after_minimum_premium', 'Subtotal', null, 17, 'sum_insured'],
            ['towing_charge', 'Towing Charge', null, 18, 'include_towing_charge'],
            ['subtotal_after_towing_charge', 'Subtotal', null, 20, 'sum_insured'],
            ['third_party_liability_cc', 'Premium for {2} CC Party Liability of {6}', null, 21, 'cubic_capacity_cc'],
            ['third_party_no_claim_discount', 'Less: {1} discount on Third Party No Claim Discount for {5} years', null, 22, 'no_claim_year'],
            ['subtotal_third_party', 'Subtotal', null, 24, 'sum_insured'],
            ['driver_pa_premium', 'Additional: Premium of Driver P. A. Insured Sum Insured Rs. {11} @ {1} %0', 1.4, 25, 'total_number_of_seats'],
            ['insured_wife_unnamed_passenger_pa', 'Add: {9} Person Insured/his wife unnamed/Passenger P.A. Per Person Rs. {10} Total Sum Insured Rs.{11} @ {1}', 1.4, 26, 'total_number_of_seats'],
            ['conductor_helper_pa', 'Add: {9} Person Conductor/Helper P. A. Insurance Per Person {10} Total Sum Insured Rs. {11} @ {1} %0', 1.4, 27, 'total_number_of_seats'],
            ['subtotal_pa', 'Subtotal', null, 29, 'sum_insured'],
            ['rsd_terrorism_premium_of_sum_insured', 'Add: RSD./Terrorism Premium @ {1}% of S.I.', 0.1, 30, 'sum_insured'],
            ['terrorism_sum_insured', 'Add: Terrorism @ {1}% of Sum Insured', 0.05, 31, 'sum_insured'],
            ['rsd_terrorism_driver_accident_insurance', 'RSD/Terrorism Premium in Driver Accident Insurance Rs.{11} @ {1}%0', 0.25, 32, 'total_number_of_seats'],
            ['rsd_terrorism_insured_wife_passenger_pa', 'Add: {9} Person Insured/his wife unnamed/Passenger P.A. OPer Person Rs. {10} Total Sum Insured Rs. {11} @ {1} %0', 0.25, 33, 'total_number_of_seats'],
            ['rsd_terrorism_conductor_helper_pa', 'Add: {9} Condt./Helper PA Insurance Per Person S.I. {10} total S.I. {11} @ {1}', 0.25, 34, 'total_number_of_seats'],
            ['ownership_transfer_charge', 'Ownership Transfer Charge {18}', null, 36, 'ownership_transfer_charge'],
        ]);
    }

    private function seedMotorcycleRates(Department $department): void
    {
        $product = $this->resolveProduct($department, 'Motorcycle InsurancePolicy');
        $rows = [
            ['__group_a', 'Group A', 'group', 'group_a', null, null, 1],
            ['as_per_cc_of_motor_cycle_basic_premium', 'as Per CC of Motor Cycle Basic Premium', 'field', 'group_a', 'sum_insured', 1.5, 2],
            ['additional_premium_for_vehicle_years_old', 'Additional Premium {1} % for Vehicle {4} years old', 'field', 'group_a', 'vehicle_age', 0, 3],
            ['subtotal_after_vehicle_age', 'Subtotal', 'field', 'group_a', null, null, 4],
            ['discount_on_voluntary_excess', '{1} % Discount on Voluntary Excess of Rs {3}', 'field', 'group_a', 'voluntary_excess', 0, 5],
            ['subtotal_after_voluntary_excess', 'Subtotal', 'field', 'group_a', null, null, 6],
            ['no_claim_discount_for_years', 'Less: {1} % No Claim Discount for {5} years', 'field', 'group_a', 'no_claim_year', 0, 7],
            ['subtotal_after_no_claim_discount', 'Subtotal', 'field', 'group_a', null, null, 8],
            ['direct_discount', 'Direct Discount {1}%', 'field', 'group_a', 'direct_discount', -2.5, 9],
            ['subtotal_after_direct_discount', 'Subtotal', 'field', 'group_a', null, null, 10],
            ['minimum_premium', 'Minimum Premium', 'field', 'group_a', null, null, 11],
            ['__subtotal_a', 'Group A Subtotal', 'subtotal', 'group_a', null, null, 12],
            ['__group_b', 'Group B Third Party', 'group', 'group_b', null, null, 13],
            ['cc_of_motorcycle', 'Premium for {2} CC Party Liability of {6}', 'field', 'group_b', 'cubic_capacity_cc', null, 14],
            ['third_party_no_claim_discount', 'Less: {1} discount on Third Party No Claim Discount for {5} years', 'field', 'group_b', 'no_claim_year', null, 15],
            ['__subtotal_b', 'Group B Subtotal', 'subtotal', 'group_b', null, null, 16],
            ['__group_c', 'Group C RSD/MD/ST', 'group', 'group_c', null, null, 17],
            ['rsd_of_sum_insured', 'Add: RSD {1}% of S.I.', 'field', 'group_c', 'sum_insured', 0.1, 18],
            ['sabotage_terrorism_sum_insured', 'Sabotage/Terrorism at {1}% of Sum Insured', 'field', 'group_c', 'sum_insured', 0.05, 19],
            ['rsd_terrorism_driver_passenger', 'RSD/Terrorism Premium in Driver and Passenger', 'field', 'group_c', 'rsd_terrorism_cover', 250, 20],
            ['__subtotal_c', 'Group C Subtotal', 'subtotal', 'group_c', null, null, 21],
            ['__group_d', 'Group D Others Income', 'group', 'group_d', null, null, 22],
            ['ownership_transfer_charge', 'Ownership Transfer Charge', 'field', 'group_d', 'ownership_transfer_charge', 0, 23],
            ['__subtotal_d', 'Group D Subtotal', 'subtotal', 'group_d', null, null, 24],
        ];

        // Configured rates are never replaced.
        if (PolicyRateRule::where('product_id', $product->id)->exists()) {
            return;
        }
        foreach ($rows as [$key, $description, $type, $groupKey, $linkedField, $rate, $sortOrder]) {
            PolicyRateRule::create([
                'department_id' => $department->id,
                'product_id' => $product->id,
                'field_id' => str_starts_with($key, '__') ? "{$key}_{$product->id}" : $key,
                'field_key' => str_starts_with($key, '__') ? "{$key}_{$product->id}" : $key,
                'risk_description' => $description,
                'row_type' => $type,
                'group_key' => $groupKey,
                'group_label' => $type === 'group' ? $description : null,
                'linked_field' => $linkedField,
                'linked_sort_order' => $sortOrder,
                'rate' => $rate,
                'rate_type' => $key === 'rsd_terrorism_driver_passenger' ? 'fixed' : 'percent',
                'sort_order' => $sortOrder,
            ]);
        }
    }

    private function seedRates(Department $department, string $productName, array $rates): void
    {
        $product = $this->resolveProduct($department, $productName);
        $groupKey = 'group_a';

        PolicyRateRule::firstOrCreate(
            ['product_id' => $product->id, 'field_key' => "__group_a_{$product->id}"],
            [
                'department_id' => $department->id,
                'field_id' => "__group_a_{$product->id}",
                'risk_description' => 'Group A',
                'row_type' => 'group',
                'group_key' => $groupKey,
                'group_label' => 'Group A',
                'rate' => null,
                'rate_type' => 'percent',
                'sort_order' => 1,
            ]
        );

        foreach ($rates as $index => $rule) {
            [$key, $description, $rate] = $rule;

            PolicyRateRule::firstOrCreate(
                ['product_id' => $product->id, 'field_key' => $key],
                [
                    'department_id' => $department->id,
                    'field_id' => $key,
                    'linked_field' => $rule[4] ?? null,
                    'risk_description' => $description,
                    'row_type' => 'field',
                    'group_key' => $groupKey,
                    'rate' => $rate,
                    'rate_type' => 'percent',
                    'sort_order' => ($rule[3] ?? $index + 1) + 1,
                ]
            );
        }

        PolicyRateRule::firstOrCreate(
            ['product_id' => $product->id, 'field_key' => "__subtotal_a_{$product->id}"],
            [
                'department_id' => $department->id,
                'field_id' => "__subtotal_a_{$product->id}",
                'risk_description' => 'Group A Subtotal',
                'row_type' => 'subtotal',
                'group_key' => $groupKey,
                'rate' => null,
                'rate_type' => 'percent',
                'sort_order' => collect($rates)->max(fn($rule) => ($rule[3] ?? 0) + 1) + 1,
            ]
        );
    }

    private function resolveProduct(Department $department, string $productName): Product
    {
        $productCode = Str::slug($department->name . '-' . $productName);
        $departmentCode = Str::slug($department->name);
        $product = Product::withTrashed()
            ->where('product_code', $productCode)
            ->orWhere(fn ($query) => $query
                ->where('department_id', $department->id)
                ->where('product_name', $productName))
            ->first();

        if (!$product) {
            $product = new Product();
        }

        $product->fill([
            'department_id' => $department->id,
            'department_code' => $departmentCode,
            'product_code' => $productCode,
            'department_name' => $department->name,
            'department_name_np' => $department->name_np,
            'product_name' => $productName,
            'product_name_np' => $productName,
        ]);
        $product->deleted_at = null;
        $product->save();

        return $product;
    }
}
