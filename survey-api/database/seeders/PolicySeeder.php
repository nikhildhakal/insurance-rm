<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PolicySeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            ['general_template', 'Standard General Clause', 'This policy is issued subject to the terms, conditions, exclusions and limitations stated in the schedule and policy wording.'],
            ['warranty_template', 'Standard Motorcycle Warranty', 'Warranted that the insured vehicle shall be used only for the purpose stated in the policy schedule and maintained in roadworthy condition.'],
            ['risk_and_situation', 'Standard Risk Situation', 'The risk is situated within Nepal and cover applies as per the declared use, location and vehicle details provided by the insured.'],
        ];

        foreach ($templates as [$field, $label, $text]) {
            if (!DB::table('policy_warranty_templates')->where([
                'field_key' => $field,
                'label' => $label,
            ])->exists()) {
                DB::table('policy_warranty_templates')->insert([
                    'field_key' => $field,
                    'label' => $label,
                    'text' => $text,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        $departmentId = DB::table('departments')->where('name', 'Motor Insurance')->value('id');

        if (!$departmentId) {
            return;
        }

        $productId = $this->resolveProduct($departmentId, 'Motorcycle InsurancePolicy')->id;

        $rules = [
            ['cc_of_motorcycle', 'CC Wise Premium Calculation', 'cubic_capacity_cc', 1, [[null, 149, 1500, 1.5], [150, 250, 1700, 1.5], [251, null, 1900, 1.5]]],
            ['additional_premium_for_vehicle_years_old', 'Old Year Loading', 'vehicle_age', 2, [[null, 5, 0, 0], [6, 10, 15, 15], [11, null, 25, 25]]],
            ['discount_on_voluntary_excess', 'Voluntary Excess', 'voluntary_excess', 3, [[500, 500, 10, 10], [1000, 1000, 15, 15], [2000, 2000, 20, 20]]],
            ['no_claim_discount_for_years', 'No Claim Year', 'no_claim_year', 4, [[1, 1, 15, 15], [2, 2, 25, 25], [3, null, 35, 35]]],
        ];

        // Configured formulas are never replaced.
        if (DB::table('policy_formula_rules')->where('product_id', $productId)->exists()) {
            $rules = [];
        }

        foreach ($rules as [$fieldKey, $particular, $inputKey, $sortOrder, $tiers]) {
            DB::table('policy_formula_rules')->insert([
                'department_id' => $departmentId,
                'product_id' => $productId,
                'field_key' => $fieldKey,
                'particular' => $particular,
                'input_key' => $inputKey,
                'section' => 'comprehensive',
                'rule_type' => 'tier',
                'formula_config' => json_encode([
                    'tiers' => array_map(fn($tier) => [
                        'min' => $tier[0],
                        'max' => $tier[1],
                        'amount' => $tier[2],
                        'premium_rate' => $tier[3],
                        'amount_type' => in_array($fieldKey, ['cc_of_motorcycle'], true) ? 'number' : 'percent',
                    ], $tiers),
                ]),
                'sort_order' => $sortOrder,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->syncProductSetting($departmentId, $productId);

        $privateVehicleId = DB::table('products')
            ->where('department_id', $departmentId)
            ->where('product_name', 'Private Vehicle  Insurance Policy')
            ->value('id');

        if (!$privateVehicleId) {
            return;
        }

        $privateRules = [
            ['first_12_lakhs_premium_as_per_cc_basis', 'First 12 lakhs premium as per cc basis', 'cubic_capacity_cc', 1, [[null, 999, 3000, 1.75], [1000, 1600, 4000, 1.75], [1601, null, 6000, 1.75]]],
            ['remaining_sum_insureds_premium', 'Remaining Sum Insureds Premium', 'declared_price_excluding_others_goods', 2, [[null, 2000000, 0, 0.84], [2000001, null, 0, 1.12]]],
            ['premium_for_trailor', 'Premium for trailor', 'details_of_others_goods_and_materials', 3, [[null, null, 0, 1.25]]],
            ['discount_on_basis_of_cc', 'Disccount on basis of CC {18}', 'cubic_capacity_cc', 4, [[null, null, 0, 0]]],
            ['subtotal_own_damage_base', 'Subtotal', 'cubic_capacity_cc', 5, [[null, null, 0, 0]]],
            ['additional_premium_for_vehicle_years_old', 'Additional Premium for vehicle years old', 'year_of_manufacture', 6, [[null, 10, 0, 0], [11, null, 0, 10]]],
            ['subtotal_after_vehicle_age', 'Subtotal', 'cubic_capacity_cc', 7, [[null, null, 0, 0]]],
            ['additional_premium_for_rented_personal_use', 'Additional Premium for vehicle rented for personal use', 'private_hire', 8, [[null, null, 0, 10]]],
            ['subtotal_after_rented_personal_use', 'Subtotal', 'cubic_capacity_cc', 9, [[null, null, 0, 0]]],
            ['discount_on_voluntary_excess', 'Discount on Voluntary Excess of Rs {3}', 'voluntary_excess', 10, [[0, 0, 0, 0], [1000, 1000, 0, 10], [2000, 2000, 0, 15], [5000, 5000, 0, 20], [10000, 10000, 0, 25]]],
            ['subtotal_after_voluntary_excess', 'Subtotal', 'cubic_capacity_cc', 11, [[null, null, 0, 0]]],
            ['no_claim_discount_for_years', 'Less: No Claim Discount for years', 'no_claim_year', 12, [[0, 0, 0, 0], [1, 1, 0, 20], [2, 2, 0, 30], [3, 3, 0, 40], [4, 4, 0, 45], [5, null, 0, 50]]],
            ['subtotal_after_no_claim_discount', 'Subtotal', 'cubic_capacity_cc', 13, [[null, null, 0, 0]]],
            ['direct_discount', 'Direct Discount', 'direct_discount', 14, [[null, null, 0, 10]]],
            ['subtotal_after_direct_discount', 'Subtotal', 'cubic_capacity_cc', 15, [[null, null, 0, 0]]],
            ['minimum_premium', 'Minimum Premium', 'cubic_capacity_cc', 16, [[null, null, 0, 0]]],
            ['subtotal_after_minimum_premium', 'Subtotal', 'cubic_capacity_cc', 17, [[null, null, 0, 0]]],
            ['towing_charge', 'Towing Charge', 'include_towing_charge', 18, [[null, null, 200, 0]]],
            ['subtotal_after_towing_charge', 'Subtotal', 'cubic_capacity_cc', 20, [[null, null, 0, 0]]],
            ['third_party_liability_cc', 'Premium for CC Party Liability', 'cubic_capacity_cc', 21, [[null, 999, 3000, 0], [1000, 1600, 4000, 0], [1601, null, 6000, 0]]],
            ['third_party_no_claim_discount', 'Less: discount on Third Party No Claim Discount for years', 'no_claim_year', 22, [[0, 0, 0, 0], [1, 1, 0, 20], [2, 2, 0, 30], [3, 3, 0, 40], [4, 4, 0, 45], [5, null, 0, 50]]],
            ['subtotal_third_party', 'Subtotal', 'cubic_capacity_cc', 24, [[null, null, 0, 0]]],
            ['driver_pa_premium', 'Additional: Premium of Driver P. A.', 'total_number_of_seats', 25, [[null, null, 0, 1.4]]],
            ['insured_wife_unnamed_passenger_pa', 'Add: unnamed/Passenger P.A.', 'total_number_of_seats', 26, [[null, null, 0, 1.4]]],
            ['conductor_helper_pa', 'Add: Conductor/Helper P. A.', 'total_number_of_seats', 27, [[null, null, 0, 1.4]]],
            ['subtotal_pa', 'Subtotal', 'cubic_capacity_cc', 29, [[null, null, 0, 0]]],
            ['rsd_terrorism_premium_of_sum_insured', 'Add: RSD./Terrorism Premium @ {1}% of S.I.', 'declared_price_excluding_others_goods', 30, [[null, null, 0, 0.15]]],
            ['terrorism_sum_insured', 'Add: Terrorism @ {1}% of Sum Insured', 'declared_price_excluding_others_goods', 31, [[null, null, 0, 0.05]]],
            ['rsd_terrorism_driver_accident_insurance', 'RSD/Terrorism Premium in Driver Accident Insurance', 'total_number_of_seats', 32, [[null, null, 0, 0.25]]],
            ['rsd_terrorism_insured_wife_passenger_pa', 'Add: insured wife/Passenger P.A.', 'total_number_of_seats', 33, [[null, null, 0, 0.25]]],
            ['rsd_terrorism_conductor_helper_pa', 'Add: Condt./Helper PA Insurance', 'total_number_of_seats', 34, [[null, null, 0, 0.25]]],
            ['ownership_transfer_charge', 'Ownership Transfer Charge {18}', 'ownership_transfer_charge', 36, [[null, null, 0, 0]]],
        ];

        foreach ($privateRules as [$fieldKey, $particular, $inputKey, $sortOrder, $tiers]) {
            if (!DB::table('policy_formula_rules')->where([
                'product_id' => $privateVehicleId,
                'field_key' => $fieldKey,
            ])->exists()) {
                DB::table('policy_formula_rules')->insert([
                    'department_id' => $departmentId,
                    'product_id' => $privateVehicleId,
                    'field_key' => $fieldKey,
                    'particular' => $particular,
                    'input_key' => $inputKey,
                    'section' => 'comprehensive',
                    'rule_type' => 'tier',
                    'formula_config' => json_encode([
                        'tiers' => array_map(fn($tier) => [
                            'min' => $tier[0],
                            'max' => $tier[1],
                            'amount' => $tier[2],
                            'premium_rate' => $tier[3],
                        ], $tiers),
                    ]),
                    'sort_order' => $sortOrder,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    private function syncProductSetting(int $departmentId, int $productId): void
    {
        $rateRows = DB::table('policy_rate_rules')
            ->where(['department_id' => $departmentId, 'product_id' => $productId])
            ->orderBy('sort_order')
            ->get();
        $formulaRules = DB::table('policy_formula_rules')
            ->where(['department_id' => $departmentId, 'product_id' => $productId])
            ->orderBy('sort_order')
            ->get()
            ->map(function ($rule) {
                $rule->formula_config = json_decode($rule->formula_config, true) ?: [];
                return (array) $rule;
            })
            ->values();
        $groups = $rateRows->where('row_type', 'group')->map(function ($group) use ($rateRows) {
            return [
                'key' => $group->group_key,
                'label' => $group->group_label ?: $group->risk_description,
                'sort_order' => $group->sort_order,
                'members' => $rateRows
                    ->where('group_key', $group->group_key)
                    ->where('row_type', 'field')
                    ->map(fn($row) => $row->field_id ?: $row->field_key)
                    ->values(),
            ];
        })->values();

        if (DB::table('policy_product_formula_settings')->where(['product_id' => $productId, 'version' => 1])->exists()) {
            return;
        }

        DB::table('policy_product_formula_settings')->insert(
            [
                'product_id' => $productId,
                'version' => 1,
                'department_id' => $departmentId,
                'settings_json' => json_encode([
                    'schema_version' => 1,
                    'rate_rows' => $rateRows->map(fn($row) => (array) $row)->values(),
                    'groups' => $groups,
                    'formula_rules' => $formulaRules,
                ]),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }

    private function resolveProduct(int $departmentId, string $productName): Product
    {
        $department = DB::table('departments')->where('id', $departmentId)->first();
        $productCode = Str::slug($department->name . '-' . $productName);
        $product = Product::withTrashed()
            ->where('product_code', $productCode)
            ->orWhere(fn($query) => $query
                ->where('department_id', $departmentId)
                ->where('product_name', $productName))
            ->first();

        if (!$product) {
            $product = new Product();
        }

        $product->fill([
            'department_id' => $departmentId,
            'department_code' => Str::slug($department->name),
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
