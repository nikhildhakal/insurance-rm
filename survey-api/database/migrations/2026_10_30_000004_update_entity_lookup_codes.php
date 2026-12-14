<?php

use App\Models\LookupType;
use App\Models\LookupValue;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up(): void
    {
        $type = LookupType::where('code', 'type_of_entity_code')->first();
        if (!$type) return;

        LookupValue::where('lookup_type_id', $type->id)
            ->whereIn('value_en', ['Sole Proprietorship', 'Partnership Firm', 'Private Limited', 'Non Profit Distributed Institution', 'Financial Institution', 'Public Limited Company', 'Co-operative', 'Trust', 'Government/Semi Government', 'NGO', 'Foreign Organization', 'Other'])
            ->update(['is_active' => false]);

        foreach (['Private Limited- Domestic (A)', 'Public Limited- Domestic (B)', 'Public Limited- Foreign (C)', 'Non Profit Organization-Domestic (D)', 'Public Enterprises-Foreign (E)', 'Public Enterprises-Domestic (F)', 'Government Entity-Foreign (G)', 'Government Entity-Domestic (H)', 'Private Firm (I)', 'Partnership-Foreign (J)', 'Partnership-Domestic (K)', 'Police, Army and Defence (L)', 'Unassociated Organization (M)', 'Non Profit Organization-Foreign (N)', 'Private Limited- Foreign (O)', 'Others (Z)'] as $i => $value) {
            LookupValue::updateOrCreate(
                ['lookup_type_id' => $type->id, 'value_en' => $value],
                ['sort_order' => $i + 1, 'is_active' => true]
            );
        }
    }

    public function down(): void {}
};
