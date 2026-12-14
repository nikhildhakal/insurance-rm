<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const FORMATTING_ORDER = [
        'english_date_format' => 10,
        'nepali_date_format' => 20,
        'invoice_amount_format' => 30,
        'pan_number_format' => 40,
        'default_stamp_duty' => 50,
        'direct_discount' => 60,
    ];

    private const COMPANY_ORDER = [
        'company_name' => 70,
        'company_name_nepali' => 80,
        'company_address' => 90,
        'company_phone' => 100,
        'company_fax' => 105,
        'company_email' => 110,
        'company_website' => 120,
        'company_vat_no' => 130,
        'company_pan_no' => 140,
    ];

    private const SITE_ORDER = [
        'site_title' => 10,
        'fiscal_year' => 20,
        'head_office_email' => 30,
        'site_logo' => 40,
        'company_stamp' => 50,
        'site_favicon' => 60,
        'login_page_image' => 70,
        'register_page_image' => 80,
        'forgot_password_page_image' => 90,
        'reset_password_page_image' => 100,
    ];

    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->string('section')->default('site')->after('type');
            $table->unsignedInteger('display_order')->default(1000)->after('section');
            $table->index(['section', 'display_order']);
        });

        foreach (self::COMPANY_ORDER as $key => $displayOrder) {
            DB::table('site_settings')
                ->where('key', $key)
                ->update([
                    'section' => 'company',
                    'display_order' => $displayOrder,
                ]);
        }

        foreach (self::SITE_ORDER as $key => $displayOrder) {
            DB::table('site_settings')
                ->where('key', $key)
                ->update([
                    'section' => 'site',
                    'display_order' => $displayOrder,
                ]);
        }

        if (Schema::hasTable('underwriting_settings')) {
            foreach (DB::table('underwriting_settings')->orderBy('id')->get() as $setting) {
                DB::table('site_settings')->updateOrInsert(
                    ['key' => $setting->key],
                    [
                        'name' => $setting->name,
                        'type' => $setting->type,
                        'section' => 'company',
                        'display_order' => self::FORMATTING_ORDER[$setting->key] ?? 1000,
                        'value_text' => $setting->value_text,
                        'value_number' => $setting->value_number,
                        'value_boolean' => $setting->value_boolean,
                        'value_photo' => $setting->value_photo,
                        'value_fiscal_year' => null,
                        'created_at' => $setting->created_at,
                        'updated_at' => $setting->updated_at,
                    ]
                );
            }

            Schema::drop('underwriting_settings');
        }

        DB::table('site_settings')->insertOrIgnore([
            'key' => 'direct_discount',
            'name' => 'Direct Discount',
            'type' => 'percentage',
            'section' => 'company',
            'display_order' => self::FORMATTING_ORDER['direct_discount'],
            'value_number' => 2.5,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('site_settings')
            ->where('key', 'direct_discount')
            ->update([
                'name' => 'Direct Discount',
                'type' => 'percentage',
                'section' => 'company',
                'display_order' => self::FORMATTING_ORDER['direct_discount'],
            ]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('underwriting_settings')) {
            Schema::create('underwriting_settings', function (Blueprint $table) {
                $table->id();
                $table->string('key')->unique();
                $table->string('name');
                $table->string('type')->default('text');
                $table->longText('value_text')->nullable();
                $table->decimal('value_number', 20, 6)->nullable();
                $table->boolean('value_boolean')->nullable();
                $table->string('value_photo')->nullable();
                $table->timestamps();
            });
        }

        foreach (DB::table('site_settings')->whereIn('key', array_keys(self::FORMATTING_ORDER))->get() as $setting) {
            DB::table('underwriting_settings')->updateOrInsert(
                ['key' => $setting->key],
                [
                    'name' => $setting->name,
                    'type' => $setting->type,
                    'value_text' => $setting->value_text,
                    'value_number' => $setting->value_number,
                    'value_boolean' => $setting->value_boolean,
                    'value_photo' => $setting->value_photo,
                    'created_at' => $setting->created_at,
                    'updated_at' => $setting->updated_at,
                ]
            );
        }

        DB::table('site_settings')->whereIn('key', array_keys(self::FORMATTING_ORDER))->delete();

        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropIndex(['section', 'display_order']);
            $table->dropColumn(['section', 'display_order']);
        });
    }
};
