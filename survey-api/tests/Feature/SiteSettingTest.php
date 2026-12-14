<?php

namespace Tests\Feature;

use App\Models\SiteSetting;
use App\Models\User;
use Database\Seeders\SiteSettingsSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class SiteSettingTest extends TestCase
{
    private User $actor;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'site_setting_test',
            'database.connections.site_setting_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
            'cache.default' => 'array',
        ]);
        DB::purge('site_setting_test');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->timestamps();
            $table->softDeletes();
        });
        (require database_path('migrations/2026_05_17_060209_create_permission_tables.php'))->up();
        $this->createSiteSettingsTable();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $permission = Permission::create(['name' => 'manage site settings', 'guard_name' => 'sanctum']);

        $this->actor = User::forceCreate([
            'name' => 'Site Settings Administrator',
            'email' => 'site-settings@example.test',
            'password' => 'password',
        ]);
        DB::table('model_has_permissions')->insert([
            'permission_id' => $permission->id,
            'model_type' => User::class,
            'model_id' => $this->actor->id,
        ]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Sanctum::actingAs($this->actor);
    }

    public function test_it_filters_and_orders_settings_by_database_metadata(): void
    {
        $this->createSetting('english_date_format', 'English Date Format', 'date_format', 'company', 20, 'DD/MM/YYYY');
        $this->createSetting('company_name', 'Company Name', 'text', 'company', 10, 'Acme');
        $this->createSetting('site_title', 'Site Title', 'text', 'site', 1, 'Survey');

        $this->getJson('/api/site-settings?section=company')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.key', 'company_name')
            ->assertJsonPath('data.1.key', 'english_date_format')
            ->assertJsonMissing(['key' => 'site_title']);
    }

    public function test_it_uses_the_stored_type_when_updating_a_section(): void
    {
        $this->createSetting('english_date_format', 'English Date Format', 'date_format', 'company', 10, 'DD/MM/YYYY');
        $this->createSetting('site_title', 'Site Title', 'text', 'site', 10, 'Survey');

        $this->postJson('/api/site-settings?section=company', [
            'settings' => [
                'english_date_format' => [
                    'key' => 'english_date_format',
                    'type' => 'text',
                    'value_text' => 'yyyy-mm-dd',
                ],
            ],
        ])
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.value_text', 'YYYY-MM-DD');

        $this->assertDatabaseHas('site_settings', [
            'key' => 'english_date_format',
            'type' => 'date_format',
            'value_text' => 'YYYY-MM-DD',
        ]);
    }

    public function test_it_rejects_invalid_dates_and_cross_section_updates(): void
    {
        $this->createSetting('english_date_format', 'English Date Format', 'date_format', 'company', 10, 'DD/MM/YYYY');
        $this->createSetting('site_title', 'Site Title', 'text', 'site', 10, 'Survey');

        $this->postJson('/api/site-settings?section=company', [
            'settings' => ['english_date_format' => ['value_text' => 'MM/YYYY']],
        ])->assertUnprocessable()->assertJsonValidationErrors('settings.english_date_format.value_text');

        $this->postJson('/api/site-settings?section=company', [
            'settings' => ['site_title' => ['value_text' => 'Changed']],
        ])->assertUnprocessable()->assertJsonValidationErrors('settings.site_title.key');

        $this->assertDatabaseHas('site_settings', ['key' => 'site_title', 'value_text' => 'Survey']);
    }

    public function test_it_validates_and_returns_percentage_values(): void
    {
        $this->createSetting('direct_discount', 'Direct Discount', 'percentage', 'company', 60, 2.5);

        $this->postJson('/api/site-settings?section=company', [
            'settings' => ['direct_discount' => ['value_number' => 7.25]],
        ])
            ->assertOk()
            ->assertJsonPath('data.0.type', 'percentage')
            ->assertJsonPath('data.0.value', 7.25);

        $this->postJson('/api/site-settings?section=company', [
            'settings' => ['direct_discount' => ['value_number' => 100.01]],
        ])->assertUnprocessable()->assertJsonValidationErrors('settings.direct_discount.value_number');

        $this->postJson('/api/site-settings?section=company', [
            'settings' => ['direct_discount' => ['value_number' => -0.01]],
        ])->assertUnprocessable()->assertJsonValidationErrors('settings.direct_discount.value_number');

        $this->assertDatabaseHas('site_settings', ['key' => 'direct_discount', 'value_number' => 7.25]);
    }

    public function test_public_settings_keep_their_allowlist(): void
    {
        $this->createSetting('site_title', 'Site Title', 'text', 'site', 10, 'Survey');
        $this->createSetting('company_name', 'Company Name', 'text', 'company', 10, 'Acme');
        $this->createSetting('company_name_nepali', 'Company Name (Nepali)', 'text', 'company', 80, 'नेपाली कम्पनी');
        $this->createSetting('company_address', 'Company Address', 'text', 'company', 90, 'Kathmandu');
        $this->createSetting('company_address_nepali', 'Company Address (Nepali)', 'text', 'company', 95, 'काठमाडौं');
        $this->createSetting('company_phone', 'Company Phone', 'text', 'company', 100, '01-5555555');
        $this->createSetting('company_fax', 'Company Fax', 'text', 'company', 105, '01-5555556');

        $this->getJson('/api/site-settings/public')
            ->assertOk()
            ->assertJsonCount(7, 'data')
            ->assertJsonPath('data.0.key', 'site_title')
            ->assertJsonPath('data.1.key', 'company_name')
            ->assertJsonPath('data.2.key', 'company_name_nepali')
            ->assertJsonPath('data.3.key', 'company_address')
            ->assertJsonPath('data.4.key', 'company_address_nepali')
            ->assertJsonPath('data.5.key', 'company_phone')
            ->assertJsonPath('data.6.key', 'company_fax');

        $this->getJson('/api/site-settings/public/company_name')->assertOk();
        $this->getJson('/api/site-settings/public/company_name_nepali')->assertOk();
    }

    public function test_combined_seeder_preserves_values_and_refreshes_metadata(): void
    {
        $this->createSetting('english_date_format', 'Old Label', 'date_format', 'site', 999, 'MM-DD-YYYY');

        $this->seed(SiteSettingsSeeder::class);

        $this->assertDatabaseHas('site_settings', [
            'key' => 'english_date_format',
            'name' => 'English Date Format',
            'section' => 'company',
            'display_order' => 200,
            'value_text' => 'MM-DD-YYYY',
        ]);
        $this->assertDatabaseHas('site_settings', [
            'key' => 'default_stamp_duty',
            'value_number' => 20,
        ]);
        $this->assertDatabaseHas('site_settings', [
            'key' => 'direct_discount',
            'type' => 'percentage',
            'section' => 'company',
            'display_order' => 250,
            'value_number' => 2.5,
        ]);
        $this->assertDatabaseHas('site_settings', [
            'key' => 'reset_password_page_image',
            'section' => 'site',
        ]);
        $this->assertDatabaseHas('site_settings', [
            'key' => 'company_address_nepali',
            'section' => 'company',
            'display_order' => 95,
        ]);
        $this->assertDatabaseHas('site_settings', [
            'key' => 'company_fax',
            'name' => 'Company Fax',
            'type' => 'text',
            'section' => 'company',
            'display_order' => 105,
        ]);
    }

    public function test_legacy_underwriting_settings_endpoint_is_removed(): void
    {
        $this->getJson('/api/underwriting-settings')->assertNotFound();
    }

    public function test_management_routes_require_the_site_settings_permission(): void
    {
        $unauthorized = User::forceCreate([
            'name' => 'Unauthorized User',
            'email' => 'unauthorized-site-settings@example.test',
            'password' => 'password',
        ]);
        Sanctum::actingAs($unauthorized);

        $this->getJson('/api/site-settings?section=company')->assertForbidden();
        $this->postJson('/api/site-settings?section=company', [
            'settings' => ['company_name' => ['value_text' => 'Blocked']],
        ])->assertForbidden();
    }

    private function createSiteSettingsTable(): void
    {
        Schema::create('site_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('name');
            $table->string('type')->default('text');
            $table->string('section')->default('site');
            $table->unsignedInteger('display_order')->default(1000);
            $table->longText('value_text')->nullable();
            $table->decimal('value_number', 20, 6)->nullable();
            $table->boolean('value_boolean')->nullable();
            $table->string('value_photo')->nullable();
            $table->string('value_fiscal_year', 20)->nullable();
            $table->timestamps();
        });
    }

    private function createSetting(
        string $key,
        string $name,
        string $type,
        string $section,
        int $displayOrder,
        mixed $value = null,
    ): SiteSetting {
        $valueColumn = match ($type) {
            'number', 'percentage' => 'value_number',
            'boolean' => 'value_boolean',
            'photo' => 'value_photo',
            'fiscal_year' => 'value_fiscal_year',
            default => 'value_text',
        };

        return SiteSetting::create([
            'key' => $key,
            'name' => $name,
            'type' => $type,
            'section' => $section,
            'display_order' => $displayOrder,
            $valueColumn => $value,
        ]);
    }
}
