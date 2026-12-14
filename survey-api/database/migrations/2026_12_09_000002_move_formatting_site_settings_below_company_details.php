<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const NEW_ORDER = [
        'english_date_format' => 200,
        'nepali_date_format' => 210,
        'invoice_amount_format' => 220,
        'pan_number_format' => 230,
        'default_stamp_duty' => 240,
        'direct_discount' => 250,
    ];

    private const OLD_ORDER = [
        'english_date_format' => 10,
        'nepali_date_format' => 20,
        'invoice_amount_format' => 30,
        'pan_number_format' => 40,
        'default_stamp_duty' => 50,
        'direct_discount' => 60,
    ];

    public function up(): void
    {
        $this->apply(self::NEW_ORDER);
    }

    public function down(): void
    {
        $this->apply(self::OLD_ORDER);
    }

    private function apply(array $orders): void
    {
        foreach ($orders as $key => $order) {
            DB::table('site_settings')->where('key', $key)->update(['display_order' => $order]);
        }

        // Drop cached setting lists so the new order shows at once.
        Cache::forever('site_settings.v', (int) Cache::get('site_settings.v', 1) + 1);
    }
};
