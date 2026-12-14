<?php

namespace Database\Seeders;

use App\Models\LookupType;
use App\Models\LookupValue;
use Illuminate\Database\Seeder;

class LookupSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            'customer_type' => ['Club/NGO/Society', 'Company', 'Co-Operative', 'Diplomats/Embassy', 'Educational', 'Firm', 'Foreign Company', 'Foreign Person', 'Government', 'Guthi', 'Individual', 'International INGO', 'NRN', 'Upabhokta Samiti'],
            'honour' => ['M/s.', 'Mr.', 'Mrs.', 'Ms.', 'none'],
            'occupation' => ['Agriculture', 'Bank and Financial Institutions (Bank/Cooperative/Micro finance/ Investment Co.)', 'Business', 'Construction Services', 'Educational Services', 'Embassy/ International Organization', 'Funds and Government Services', 'Health Services (Hospital/Clinic)', 'Hydroelectricity Generator', 'Manufacturer', 'NGO/INGO', 'Services', 'Student', 'Tourism Industry (Hotel/ Resort/ Clubs/Resort/ Travelling Agents)', 'Yatayat Byabasayi', 'Other'],
            'party_inspection_category' => ['High Risk', 'Medium Risk', 'Low Risk'],
            'risk_factor' => ['Any other suspicious activities done by customer', 'Customer doing multiple transaction on cash', 'Customer doing transaction just below Threshold limit repetitively. Threshold limit is total premium', 'Customer transacting above threshold limit.', 'Customer who denies or neglect to provide complete details as mentioned on the KYC form', 'Customer who is not in direct contact with the office. (other than with agent and field officer)', 'Institution which financial reports are not published or general public has no access with the finan', 'Non-resident and foreign citizens', 'Political Exposed Persons (PEPS)'],
            'id_type' => ['Citizenship', 'National ID', 'Passport'],
            'gender' => ['Male', 'Female', 'Other'],
            'payment_source' => ['Salary/Income', 'Business Income', 'Loan', 'Savings', 'Other'],
            'type_of_entity_code' => ['Private Limited- Domestic (A)', 'Public Limited- Domestic (B)', 'Public Limited- Foreign (C)', 'Non Profit Organization-Domestic (D)', 'Public Enterprises-Foreign (E)', 'Public Enterprises-Domestic (F)', 'Government Entity-Foreign (G)', 'Government Entity-Domestic (H)', 'Private Firm (I)', 'Partnership-Foreign (J)', 'Partnership-Domestic (K)', 'Police, Army and Defence (L)', 'Unassociated Organization (M)', 'Non Profit Organization-Foreign (N)', 'Private Limited- Foreign (O)', 'Others (Z)'],
            'policy_type_code' => ['Fresh Policy', 'Renewal Policy', 'Endorsement'],
            'document_type_code' => ['Draft Policy', 'Debit Note', 'Tax Invoice', 'Credit Note', 'Premium Collection', 'Deposit Collection'],
        ];

        foreach ($data as $code => $values) {
            $type = LookupType::updateOrCreate(
                ['code' => $code],
                ['label' => ucwords(str_replace('_', ' ', $code)), 'is_active' => true]
            );

            foreach ($values as $i => $valueEn) {
                $valueCode = match ($code) {
                    'policy_type_code' => ['01', '02', '03'][$i] ?? null,
                    'document_type_code' => ['DRAFT', 'DRNOTE', 'TI', 'CN', 'PPR', 'DCR'][$i] ?? null,
                    default => null,
                };
                LookupValue::updateOrCreate(
                    ['lookup_type_id' => $type->id, 'value_en' => $valueEn],
                    ['code' => $valueCode, 'sort_order' => $i + 1, 'is_active' => true]
                );
            }
        }
    }
}
