<?php

use App\Models\NumberingSetting;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up(): void
    {
        $setting = NumberingSetting::where('type', 'document')->first();
        if (!$setting) return;

        $components = $setting->components ?: [];
        foreach (['department_code', 'class_code'] as $component) {
            if (!in_array($component, $components, true)) {
                $documentIndex = array_search('document_type_code', $components, true);
                $insertAt = $documentIndex === false ? 0 : $documentIndex;
                array_splice($components, $insertAt, 0, [$component]);
            }
        }
        $setting->components = array_values(array_unique($components));
        $setting->save();
    }

    public function down(): void
    {
        $setting = NumberingSetting::where('type', 'document')->first();
        if (!$setting) return;

        $setting->components = array_values(array_diff(
            $setting->components ?: [],
            ['department_code', 'class_code'],
        ));
        $setting->save();
    }
};
