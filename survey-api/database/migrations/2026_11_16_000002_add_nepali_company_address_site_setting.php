<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('site_settings')->insertOrIgnore([
            'key' => 'company_address_nepali',
            'name' => 'Company Address (Nepali)',
            'type' => 'text',
            'section' => 'company',
            'display_order' => 95,
            'value_text' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('site_settings')
            ->where('key', 'company_address_nepali')
            ->delete();
    }
};
