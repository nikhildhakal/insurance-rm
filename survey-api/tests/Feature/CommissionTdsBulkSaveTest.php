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

class CommissionTdsBulkSaveTest extends TestCase
{
    private User $actor;

    private int $departmentId;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'commission_tds_test',
            'database.connections.commission_tds_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
            'cache.default' => 'array',
        ]);
        DB::purge('commission_tds_test');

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

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $permission = Permission::create(['name' => 'create client', 'guard_name' => 'sanctum']);
        $this->actor = User::forceCreate([
            'name' => 'Commission Administrator',
            'email' => 'commission@example.test',
            'password' => 'password',
        ]);
        DB::table('model_has_permissions')->insert([
            'permission_id' => $permission->id,
            'model_type' => User::class,
            'model_id' => $this->actor->id,
        ]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Sanctum::actingAs($this->actor);

        $this->departmentId = DB::table('departments')->insertGetId([
            'name' => 'Motor Insurance',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_it_bulk_creates_and_updates_settings_by_fiscal_year_department_and_agency_type(): void
    {
        $payload = [
            'rows' => [
                $this->row('institutional', 12.5),
                $this->row('natural_person', 8),
            ],
        ];
        $created = $this->postJson('/api/commission-tds-settings/bulk', $payload)
            ->assertOk()
            ->assertJsonCount(2)
            ->json();

        $institutional = collect($created)->firstWhere('agency_type', 'institutional');
        $naturalPerson = collect($created)->firstWhere('agency_type', 'natural_person');
        $this->assertNotEmpty($institutional['id']);
        $this->assertNotEmpty($naturalPerson['id']);

        $updated = $this->postJson('/api/commission-tds-settings/bulk', [
            'rows' => [
                $this->row('institutional', 17.25),
            ],
        ])->assertOk()->assertJsonCount(1)->json();

        $this->assertSame($institutional['id'], $updated[0]['id']);
        $this->assertSame('17.25', $updated[0]['commission_percentage']);
        $this->assertSame($this->actor->id, $updated[0]['updated_by']['id']);
        $this->assertDatabaseCount('commission_tds_settings', 2);
    }

    public function test_it_rejects_duplicate_or_invalid_rows_without_saving_any_settings(): void
    {
        $this->postJson('/api/commission-tds-settings/bulk', [
            'rows' => [
                $this->row('institutional', 12),
                $this->row('institutional', 15),
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors('rows.1.department_id');
        $this->assertDatabaseCount('commission_tds_settings', 0);

        $this->postJson('/api/commission-tds-settings/bulk', [
            'rows' => [
                $this->row('institutional', 12),
                [...$this->row('natural_person', 101), 'commission_tax_percentage' => 101],
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors([
            'rows.1.commission_percentage',
            'rows.1.commission_tax_percentage',
        ]);
        $this->assertDatabaseCount('commission_tds_settings', 0);
    }

    private function row(string $agencyType, float $commission): array
    {
        return [
            'fiscal_year' => '2083/84',
            'department_id' => $this->departmentId,
            'agency_type' => $agencyType,
            'commission_percentage' => $commission,
            'is_default' => true,
            'commission_tax_percentage' => 5,
        ];
    }
}
