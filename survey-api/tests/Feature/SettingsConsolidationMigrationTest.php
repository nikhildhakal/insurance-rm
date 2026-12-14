<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SettingsConsolidationMigrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'settings_migration_test',
            'database.connections.settings_migration_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);
        DB::purge('settings_migration_test');

        $this->createSettingsTable('site_settings', true);
        $this->createSettingsTable('underwriting_settings');
    }

    public function test_it_migrates_authoritative_values_and_rolls_back(): void
    {
        DB::table('site_settings')->insert([
            'key' => 'english_date_format',
            'name' => 'Conflicting Site Value',
            'type' => 'text',
            'value_text' => 'site value',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('underwriting_settings')->insert([
            'key' => 'english_date_format',
            'name' => 'English Date Format',
            'type' => 'date_format',
            'value_text' => 'DD/MM/YYYY',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $migration = require database_path('migrations/2026_10_12_000003_consolidate_underwriting_settings_into_site_settings.php');
        $migration->up();

        $this->assertFalse(Schema::hasTable('underwriting_settings'));
        $this->assertDatabaseHas('site_settings', [
            'key' => 'english_date_format',
            'name' => 'English Date Format',
            'type' => 'date_format',
            'section' => 'company',
            'display_order' => 10,
            'value_text' => 'DD/MM/YYYY',
        ]);
        $this->assertDatabaseHas('site_settings', [
            'key' => 'direct_discount',
            'name' => 'Direct Discount',
            'type' => 'percentage',
            'section' => 'company',
            'display_order' => 60,
            'value_number' => 2.5,
        ]);

        $migration->down();

        $this->assertTrue(Schema::hasTable('underwriting_settings'));
        $this->assertFalse(Schema::hasColumn('site_settings', 'section'));
        $this->assertDatabaseHas('underwriting_settings', [
            'key' => 'english_date_format',
            'value_text' => 'DD/MM/YYYY',
        ]);
        $this->assertDatabaseHas('underwriting_settings', [
            'key' => 'direct_discount',
            'type' => 'percentage',
            'value_number' => 2.5,
        ]);
        $this->assertDatabaseMissing('site_settings', ['key' => 'english_date_format']);
    }

    private function createSettingsTable(string $tableName, bool $withFiscalYear = false): void
    {
        Schema::create($tableName, function (Blueprint $table) use ($withFiscalYear) {
            $table->id();
            $table->string('key')->unique();
            $table->string('name');
            $table->string('type')->default('text');
            $table->longText('value_text')->nullable();
            $table->decimal('value_number', 20, 6)->nullable();
            $table->boolean('value_boolean')->nullable();
            $table->string('value_photo')->nullable();
            if ($withFiscalYear) {
                $table->string('value_fiscal_year', 20)->nullable();
            }
            $table->timestamps();
        });
    }
}
