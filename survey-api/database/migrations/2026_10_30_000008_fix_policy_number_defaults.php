<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        foreach (['policy', 'document'] as $type) {
            $row = DB::table('numbering_settings')->where('type', $type)->first();
            if (!$row) continue;
            $components = array_values(array_filter(
                json_decode($row->components, true) ?: [],
                fn ($component) => $component !== 'policy_type_code',
            ));
            DB::table('numbering_settings')->where('type', $type)->update([
                'components' => json_encode($components),
                'separator' => '/',
            ]);
        }
    }

    public function down(): void {}
};
