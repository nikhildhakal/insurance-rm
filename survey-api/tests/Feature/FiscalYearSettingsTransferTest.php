<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class FiscalYearSettingsTransferTest extends TestCase
{
    private User $actor;

    private int $fieldOfficerId;

    private int $departmentId;

    private int $productId;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'fiscal_year_transfer_test',
            'database.connections.fiscal_year_transfer_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
            'cache.default' => 'array',
        ]);
        DB::purge('fiscal_year_transfer_test');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->timestamps();
            $table->softDeletes();
        });
        (require database_path('migrations/2026_05_17_060209_create_permission_tables.php'))->up();
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('product_name');
            $table->timestamps();
        });
        Schema::create('field_officers', function (Blueprint $table) {
            $table->id();
            $table->string('name_english');
            $table->softDeletes();
            $table->timestamps();
        });
        Schema::create('fiscal_years', function (Blueprint $table) {
            $table->id();
            $table->string('fiscal_year', 20)->nullable()->unique();
            $table->date('start_date')->nullable();
            $table->string('start_date_bs', 20)->nullable();
            $table->date('end_date')->nullable();
            $table->string('end_date_bs', 20)->nullable();
            $table->string('year_of_operation', 20)->nullable();
            $table->string('report_year', 10)->nullable();
            $table->boolean('is_default')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
        Schema::create('field_officer_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('field_officer_id')->constrained('field_officers')->cascadeOnDelete();
            $table->string('fiscal_year', 20);
            $table->json('targets');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['field_officer_id', 'fiscal_year']);
        });
        Schema::create('commission_tds_settings', function (Blueprint $table) {
            $table->id();
            $table->string('fiscal_year', 20)->nullable();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('agency_type', 30)->nullable();
            $table->decimal('commission_percentage', 5, 2)->nullable();
            $table->boolean('is_default')->nullable();
            $table->decimal('commission_tax_percentage', 5, 2)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['fiscal_year', 'department_id', 'agency_type']);
        });
        Schema::create('classwise_vat_settings', function (Blueprint $table) {
            $table->id();
            $table->string('fiscal_year', 20);
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->decimal('vat_percentage', 5, 2)->default(0);
            $table->boolean('is_default')->default(true);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['fiscal_year', 'department_id', 'product_id']);
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $permission = Permission::create(['name' => 'create client', 'guard_name' => 'sanctum']);
        $this->actor = User::forceCreate([
            'name' => 'Fiscal Year Administrator',
            'email' => 'fiscal-year-admin@example.test',
            'password' => 'password',
        ]);
        DB::table('model_has_permissions')->insert([
            'permission_id' => $permission->id,
            'model_type' => User::class,
            'model_id' => $this->actor->id,
        ]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Sanctum::actingAs($this->actor);

        $now = now();
        $this->fieldOfficerId = DB::table('field_officers')->insertGetId([
            'name_english' => 'Officer One',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $this->departmentId = DB::table('departments')->insertGetId([
            'name' => 'Motor',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $this->productId = DB::table('products')->insertGetId([
            'product_name' => 'Private Vehicle',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('fiscal_years')->insert([
            'fiscal_year' => '2082/83',
            'is_default' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('field_officer_targets')->insert([
            'field_officer_id' => $this->fieldOfficerId,
            'fiscal_year' => '2082/83',
            'targets' => json_encode(['motor' => 1000]),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('commission_tds_settings')->insert([
            'fiscal_year' => '2082/83',
            'department_id' => $this->departmentId,
            'agency_type' => 'institutional',
            'commission_percentage' => 15,
            'is_default' => true,
            'commission_tax_percentage' => 5,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('classwise_vat_settings')->insert([
            'fiscal_year' => '2082/83',
            'department_id' => $this->departmentId,
            'product_id' => $this->productId,
            'vat_percentage' => 13,
            'is_default' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function test_it_transfers_all_supported_settings_from_the_default_year_transactionally(): void
    {
        $this->postJson('/api/fiscal-years', [
            'fiscal_year' => '2083/84',
            'is_default' => true,
            'transfer_settings' => true,
            'transfer_from_fiscal_year' => '2082/83',
        ])->assertCreated()->assertJsonPath('fiscal_year', '2083/84');

        $this->assertDatabaseHas('fiscal_years', ['fiscal_year' => '2082/83', 'is_default' => 0]);
        $this->assertDatabaseHas('fiscal_years', ['fiscal_year' => '2083/84', 'is_default' => 1]);
        $this->assertDatabaseHas('field_officer_targets', [
            'field_officer_id' => $this->fieldOfficerId,
            'fiscal_year' => '2083/84',
            'updated_by' => $this->actor->id,
        ]);
        $this->assertDatabaseHas('commission_tds_settings', [
            'fiscal_year' => '2083/84',
            'department_id' => $this->departmentId,
            'agency_type' => 'institutional',
            'commission_percentage' => 15,
            'updated_by' => $this->actor->id,
        ]);
        $this->assertDatabaseHas('classwise_vat_settings', [
            'fiscal_year' => '2083/84',
            'department_id' => $this->departmentId,
            'product_id' => $this->productId,
            'vat_percentage' => 13,
            'updated_by' => $this->actor->id,
        ]);
    }

    public function test_it_can_create_a_year_without_transferring_settings(): void
    {
        $this->postJson('/api/fiscal-years', [
            'fiscal_year' => '2083/84',
            'transfer_settings' => false,
        ])->assertCreated();

        $this->assertDatabaseCount('fiscal_years', 2);
        $this->assertDatabaseCount('field_officer_targets', 1);
        $this->assertDatabaseCount('commission_tds_settings', 1);
        $this->assertDatabaseCount('classwise_vat_settings', 1);
    }

    public function test_it_preserves_settings_that_already_exist_for_the_destination_year(): void
    {
        $now = now();
        DB::table('field_officer_targets')->insert([
            'field_officer_id' => $this->fieldOfficerId,
            'fiscal_year' => '2083/84',
            'targets' => json_encode(['motor' => 2000]),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('commission_tds_settings')->insert([
            'fiscal_year' => '2083/84',
            'department_id' => $this->departmentId,
            'agency_type' => 'institutional',
            'commission_percentage' => 20,
            'is_default' => false,
            'commission_tax_percentage' => 7,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('classwise_vat_settings')->insert([
            'fiscal_year' => '2083/84',
            'department_id' => $this->departmentId,
            'product_id' => $this->productId,
            'vat_percentage' => 10,
            'is_default' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->postJson('/api/fiscal-years', [
            'fiscal_year' => '2083/84',
            'transfer_settings' => true,
            'transfer_from_fiscal_year' => '2082/83',
        ])->assertCreated();

        $this->assertDatabaseCount('field_officer_targets', 2);
        $this->assertDatabaseHas('field_officer_targets', [
            'field_officer_id' => $this->fieldOfficerId,
            'fiscal_year' => '2083/84',
            'targets' => json_encode(['motor' => 2000]),
        ]);
        $this->assertDatabaseCount('commission_tds_settings', 2);
        $this->assertDatabaseHas('commission_tds_settings', [
            'fiscal_year' => '2083/84',
            'department_id' => $this->departmentId,
            'agency_type' => 'institutional',
            'commission_percentage' => 20,
            'commission_tax_percentage' => 7,
        ]);
        $this->assertDatabaseCount('classwise_vat_settings', 2);
        $this->assertDatabaseHas('classwise_vat_settings', [
            'fiscal_year' => '2083/84',
            'department_id' => $this->departmentId,
            'product_id' => $this->productId,
            'vat_percentage' => 10,
        ]);
    }

    public function test_it_rejects_a_transfer_if_the_default_year_changed(): void
    {
        $this->postJson('/api/fiscal-years', [
            'fiscal_year' => '2083/84',
            'is_default' => true,
            'transfer_settings' => true,
            'transfer_from_fiscal_year' => 'another-year',
        ])->assertUnprocessable()->assertJsonValidationErrors('transfer_from_fiscal_year');

        $this->assertDatabaseCount('fiscal_years', 1);
        $this->assertDatabaseHas('fiscal_years', ['fiscal_year' => '2082/83', 'is_default' => 1]);
        $this->assertDatabaseCount('field_officer_targets', 1);
        $this->assertDatabaseCount('commission_tds_settings', 1);
        $this->assertDatabaseCount('classwise_vat_settings', 1);
    }
}
