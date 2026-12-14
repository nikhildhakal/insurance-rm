<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const SETTINGS = [
        ['key' => 'invoice_amount_format', 'name' => 'Invoice Amount Format', 'display_order' => 220],
        ['key' => 'pan_number_format', 'name' => 'PAN Number Format', 'display_order' => 230],
    ];

    public function up(): void
    {
        DB::table('site_settings')
            ->whereIn('key', array_column(self::SETTINGS, 'key'))
            ->delete();

        $this->bumpCache();
    }

    public function down(): void
    {
        foreach (self::SETTINGS as $setting) {
            DB::table('site_settings')->insertOrIgnore([
                ...$setting,
                'type' => 'text',
                'section' => 'company',
                'value_text' => 'English',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->bumpCache();
    }

    // Drop cached setting lists so the change shows at once.
    private function bumpCache(): void
    {
        Cache::forever('site_settings.v', (int) Cache::get('site_settings.v', 1) + 1);
    }
};
