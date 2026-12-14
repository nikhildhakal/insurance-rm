<?php

namespace Database\Seeders;

use App\Models\SiteSetting;
use Illuminate\Database\Seeder;

class SiteSettingsSeeder extends Seeder
{
    /**
     * Seed every site, company, and formatting setting without replacing
     * values that have already been configured.
     */
    public function run(): void
    {
        $settings = [
            ['key' => 'english_date_format', 'name' => 'English Date Format', 'type' => 'date_format', 'section' => 'company', 'display_order' => 200, 'value_text' => 'DD/MM/YYYY'],
            ['key' => 'nepali_date_format', 'name' => 'Nepali Date Format', 'type' => 'date_format', 'section' => 'company', 'display_order' => 210, 'value_text' => 'YYYY/MM/DD'],
            ['key' => 'default_stamp_duty', 'name' => 'Stamp Duty (Default)', 'type' => 'number', 'section' => 'company', 'display_order' => 240, 'value_number' => 20],
            // JSON {"<department id>": "en"|"ne"}; departments not listed use English for marine / aviation, else Nepali.
            ['key' => 'schedule_language_by_department', 'name' => 'Default Schedule Language', 'type' => 'schedule_language', 'section' => 'company', 'display_order' => 245, 'value_text' => '{}'],
            ['key' => 'direct_discount', 'name' => 'Direct Discount', 'type' => 'percentage', 'section' => 'company', 'display_order' => 250, 'value_number' => 2.5],
            ['key' => 'company_code', 'name' => 'Company Code', 'type' => 'text', 'section' => 'company', 'display_order' => 65],
            ['key' => 'company_name', 'name' => 'Company Name (English)', 'type' => 'text', 'section' => 'company', 'display_order' => 70, 'value_text' => 'Generic Insurance Company'],
            ['key' => 'company_name_nepali', 'name' => 'Company Name (Nepali)', 'type' => 'text', 'section' => 'company', 'display_order' => 80],
            ['key' => 'company_address', 'name' => 'Company Address', 'type' => 'text', 'section' => 'company', 'display_order' => 90],
            ['key' => 'company_address_nepali', 'name' => 'Company Address (Nepali)', 'type' => 'text', 'section' => 'company', 'display_order' => 95],
            ['key' => 'company_phone', 'name' => 'Company Phone', 'type' => 'text', 'section' => 'company', 'display_order' => 100],
            ['key' => 'company_fax', 'name' => 'Company Fax', 'type' => 'text', 'section' => 'company', 'display_order' => 105],
            ['key' => 'company_email', 'name' => 'Company Email', 'type' => 'text', 'section' => 'company', 'display_order' => 110],
            ['key' => 'company_website', 'name' => 'Company Website', 'type' => 'text', 'section' => 'company', 'display_order' => 120],
            ['key' => 'company_vat_no', 'name' => 'VAT No.', 'type' => 'text', 'section' => 'company', 'display_order' => 130],
            ['key' => 'company_pan_no', 'name' => 'PAN No.', 'type' => 'text', 'section' => 'company', 'display_order' => 140],
            ['key' => 'site_title', 'name' => 'Site Title', 'type' => 'text', 'section' => 'site', 'display_order' => 10, 'value_text' => config('app.name', 'Survey Management System')],
            ['key' => 'fiscal_year', 'name' => 'Fiscal Year', 'type' => 'fiscal_year', 'section' => 'site', 'display_order' => 20],
            ['key' => 'head_office_email', 'name' => 'Head Office Email', 'type' => 'text', 'section' => 'site', 'display_order' => 30],
            ['key' => 'site_logo', 'name' => 'Site Logo', 'type' => 'photo', 'section' => 'site', 'display_order' => 40, 'value_photo' => '/img/logo.jpeg'],
            ['key' => 'company_stamp', 'name' => 'Company Stamp', 'type' => 'photo', 'section' => 'site', 'display_order' => 50, 'value_photo' => '/img/logo.jpeg'],
            ['key' => 'site_favicon', 'name' => 'Site Favicon', 'type' => 'photo', 'section' => 'site', 'display_order' => 60, 'value_photo' => '/img/logo.jpeg'],
            ['key' => 'login_page_image', 'name' => 'Login Page Image', 'type' => 'photo', 'section' => 'site', 'display_order' => 70, 'value_photo' => '/img/login-page.jpeg'],
            ['key' => 'register_page_image', 'name' => 'Register Page Image', 'type' => 'photo', 'section' => 'site', 'display_order' => 80, 'value_photo' => '/img/login-page.jpeg'],
            ['key' => 'forgot_password_page_image', 'name' => 'Forgot Password Page Image', 'type' => 'photo', 'section' => 'site', 'display_order' => 90, 'value_photo' => '/img/login-page.jpeg'],
            ['key' => 'reset_password_page_image', 'name' => 'Reset Password Page Image', 'type' => 'photo', 'section' => 'site', 'display_order' => 100, 'value_photo' => '/img/login-page.jpeg'],
        ];

        $valueColumns = ['value_text', 'value_number', 'value_boolean', 'value_photo', 'value_fiscal_year'];

        foreach ($settings as $definition) {
            $setting = SiteSetting::firstOrNew(['key' => $definition['key']]);
            $isNew = ! $setting->exists;

            $setting->fill([
                'key' => $definition['key'],
                'name' => $definition['name'],
                'type' => $definition['type'],
                'section' => $definition['section'],
                'display_order' => $definition['display_order'],
            ]);

            if ($isNew) {
                foreach ($valueColumns as $column) {
                    $setting->{$column} = $definition[$column] ?? null;
                }
            }

            $setting->save();
        }
    }
}
