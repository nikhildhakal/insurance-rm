<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private array $settings = [
        ['key' => 'company_name_nepali', 'name' => 'Company Name (Nepali)'],
        ['key' => 'company_address', 'name' => 'Company Address'],
        ['key' => 'company_phone', 'name' => 'Company Phone'],
        ['key' => 'company_fax', 'name' => 'Company Fax'],
        ['key' => 'company_email', 'name' => 'Company Email'],
        ['key' => 'company_website', 'name' => 'Company Website'],
        ['key' => 'company_vat_no', 'name' => 'VAT No.'],
        ['key' => 'company_pan_no', 'name' => 'PAN No.'],
    ];

    public function up(): void
    {
        foreach ($this->settings as $setting) {
            DB::table('site_settings')->insertOrIgnore([
                'key' => $setting['key'],
                'name' => $setting['name'],
                'type' => 'text',
                'value_text' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('site_settings')
            ->whereIn('key', array_column($this->settings, 'key'))
            ->delete();
    }
};
