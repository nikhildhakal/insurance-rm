<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('site_settings')->insertOrIgnore([
            'key' => 'company_fax',
            'name' => 'Company Fax',
            'type' => 'text',
            'section' => 'company',
            'display_order' => 105,
            'value_text' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('site_settings')
            ->where('key', 'company_fax')
            ->delete();
    }
};
