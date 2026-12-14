<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Seed the 10 main headings as medical sub loss types
        $headings = [
            'Hospitalization Expenses',
            'Doctor & Surgeon Fees',
            'Medicines & Consumables',
            'Diagnostic & Investigation Costs',
            'Pre-Hospitalization Expenses',
            'Post-Hospitalization Expenses',
            'Ambulance Charges',
            'Personal Accident Cover',
            'Non-Payable / Excluded Items',
            'Policy Limits & Deductions',
        ];

        $now = now();
        $subInserts = [];
        foreach ($headings as $idx => $h) {
            $name = 'medical_heading_' . ($idx + 1);
            $subInserts[] = ['name' => $name, 'display_name' => $h, 'damage_id' => null, 'created_at' => $now, 'updated_at' => $now];
        }

        DB::table('medical_sub_loss_types')->insertOrIgnore($subInserts);

        // Seed related main losses (subheadings)
        $mainMap = [
            ['Room rent / bed charges','ICU charges (if applicable)','Nursing charges','Operation theatre (OT) charges'],
            ['Consultation charges','Surgeon fees','Anaesthetist fees','Specialist visits'],
            ['Prescribed medicines','Surgical materials (bandages, implants, etc.)','Consumables used during treatment'],
            ['X-ray, CT scan, MRI','Blood tests, lab tests','ECG and other investigations'],
            ['Expenses incurred before admission','Doctor consultation before admission','Diagnostic tests done before hospitalization'],
            ['Expenses incurred after discharge','Follow-up visits','Medicines','Rehabilitation costs'],
            ['Cost of transporting patient to hospital'],
            ['Death compensation','Permanent disability compensation','Temporary disability benefits'],
            ['Registration charges','Service charges','Non-medical items (gloves, masks, toiletries, etc.)','Food for attendants'],
            ['Room rent limits','Sub-limits on certain treatments','Deductibles / co-payments','Policy coverage limits'],
        ];

        $mainInserts = [];
        foreach ($mainMap as $idx => $items) {
            // find sub id by name
            $sub = DB::table('medical_sub_loss_types')->where('name', 'medical_heading_' . ($idx + 1))->first();
            $subId = $sub ? $sub->id : null;
            foreach ($items as $it) {
                $mn = strtolower(str_replace(' ', '_', preg_replace('/[^A-Za-z0-9 ]/', '', $it))); // Clean string for 'name'
                $mainInserts[] = ['name' => $mn . '_' . ($idx + 1), 'display_name' => $it, 'damage_id' => null, 'sub_loss_type_id' => $subId, 'created_at' => $now, 'updated_at' => $now];
            }
        }

        DB::table('medical_main_losses')->insertOrIgnore($mainInserts);
    }

    public function down(): void
    {
        // remove seeded mains and subs
        for ($i = 1; $i <= 10; $i++) {
            DB::table('medical_main_losses')->where('name', 'like', '%_' . $i)->delete();
            DB::table('medical_sub_loss_types')->where('name', 'medical_heading_' . $i)->delete();
        }
    }
};
