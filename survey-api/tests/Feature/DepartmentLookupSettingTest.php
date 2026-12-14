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

class DepartmentLookupSettingTest extends TestCase
{
    private User $actor;

    private int $departmentId;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'department_lookup_test',
            'database.connections.department_lookup_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
            'cache.default' => 'array',
        ]);
        DB::purge('department_lookup_test');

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
            $table->boolean('is_enabled')->default(true);
            $table->timestamps();
        });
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
        (require database_path('migrations/2026_10_09_000001_create_department_lookup_settings_table.php'))->up();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $permissions = collect([
            'view department lookup settings',
            'add department setting',
            'edit department setting',
            'delete department setting',
            'view policy',
        ])
            ->map(fn (string $name) => Permission::create(['name' => $name, 'guard_name' => 'sanctum']));

        $this->actor = User::forceCreate([
            'name' => 'Settings Administrator',
            'email' => 'settings@example.test',
            'password' => 'password',
        ]);
        foreach ($permissions as $permission) {
            DB::table('model_has_permissions')->insert([
                'permission_id' => $permission->id,
                'model_type' => User::class,
                'model_id' => $this->actor->id,
            ]);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Sanctum::actingAs($this->actor);

        $this->departmentId = $this->createDepartment('Motor Insurance');
    }

    public function test_it_lists_enabled_departments_and_starts_with_no_settings(): void
    {
        $this->getJson('/api/department-lookup-settings/options')
            ->assertOk()
            ->assertJsonFragment(['id' => $this->departmentId, 'name' => 'Motor Insurance']);

        $this->getJson($this->settingsUrl($this->departmentId))
            ->assertOk()
            ->assertExactJson([]);
    }

    public function test_it_lists_only_existing_general_settings(): void
    {
        DB::table('site_settings')->insert([
            [
                'key' => 'default_stamp_duty',
                'name' => 'Stamp Duty (Default)',
                'type' => 'number',
                'section' => 'company',
                'display_order' => 50,
                'value_number' => 20,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'direct_discount',
                'name' => 'Direct Discount',
                'type' => 'percentage',
                'section' => 'company',
                'display_order' => 60,
                'value_number' => 2.5,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'company_name',
                'name' => 'Company Name',
                'type' => 'text',
                'section' => 'company',
                'display_order' => 70,
                'value_text' => 'Hidden Company',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $this->getJson('/api/department-lookup-settings/general-settings')
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.key', 'default_stamp_duty')
            ->assertJsonPath('0.value', 20)
            ->assertJsonPath('1.key', 'direct_discount')
            ->assertJsonPath('1.value', 2.5)
            ->assertJsonMissing(['key' => 'company_name']);

        $this->putJson('/api/department-lookup-settings/general-settings/default_stamp_duty', [
            'value' => 35.5,
        ])
            ->assertOk()
            ->assertJsonPath('key', 'default_stamp_duty')
            ->assertJsonPath('value', 35.5);

        $this->putJson('/api/department-lookup-settings/general-settings/direct_discount', [
            'value' => 7.25,
        ])
            ->assertOk()
            ->assertJsonPath('key', 'direct_discount')
            ->assertJsonPath('value', 7.25);

        $this->putJson('/api/department-lookup-settings/general-settings/direct_discount', [
            'value' => 100.01,
        ])->assertUnprocessable()->assertJsonValidationErrors('value');

        $this->putJson('/api/department-lookup-settings/general-settings/company_name', [
            'value' => 10,
        ])->assertNotFound();

        $this->assertDatabaseHas('site_settings', [
            'key' => 'default_stamp_duty',
            'value_number' => 35.5,
        ]);
        $this->assertDatabaseHas('site_settings', [
            'key' => 'direct_discount',
            'value_number' => 7.25,
        ]);
    }

    public function test_it_creates_an_immutable_key_and_updates_other_fields_with_audit_metadata(): void
    {
        $created = $this->postJson('/api/department-lookup-settings', [
            'department_id' => $this->departmentId,
            'label' => 'Driver Sum Insured',
            'value' => 500000,
        ])->assertCreated()
            ->assertJsonPath('label', 'Driver Sum Insured')
            ->assertJsonPath('key', 'driver_sum_insured')
            ->assertJsonPath('updated_by.name', $this->actor->name)
            ->assertJsonPath('value', '500000.000000');

        $this->putJson('/api/department-lookup-settings/'.$created->json('id'), [
            'department_id' => $this->departmentId,
            'label' => 'Driver Premium Rate',
            'key' => 'attempted_key_change',
            'value' => 12.75,
        ])->assertOk()
            ->assertJsonPath('label', 'Driver Premium Rate')
            ->assertJsonPath('key', 'driver_sum_insured')
            ->assertJsonPath('value', '12.750000');

        $this->assertDatabaseHas('department_lookup_settings', [
            'department_id' => $this->departmentId,
            'label' => 'Driver Premium Rate',
            'key' => 'driver_sum_insured',
            'updated_by' => $this->actor->id,
        ]);
    }

    public function test_the_same_key_can_be_used_by_different_departments(): void
    {
        $otherDepartmentId = $this->createDepartment('Marine Insurance');
        foreach ([$this->departmentId, $otherDepartmentId] as $departmentId) {
            $this->postJson('/api/department-lookup-settings', [
                'department_id' => $departmentId,
                'label' => 'Premium Rate',
                'value' => $departmentId,
            ])->assertCreated();
        }

        $this->assertDatabaseCount('department_lookup_settings', 2);
    }

    public function test_it_rejects_duplicate_or_invalid_keys_and_values(): void
    {
        $payload = [
            'department_id' => $this->departmentId,
            'label' => 'Driver Sum Insured',
            'value' => 1,
        ];
        $this->postJson('/api/department-lookup-settings', $payload)->assertCreated();
        $this->postJson('/api/department-lookup-settings', [
            ...$payload,
            'label' => 'driver-sum insured',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('key');

        $this->postJson('/api/department-lookup-settings', [
            'department_id' => $this->departmentId,
            'label' => '123 Invalid Key',
            'value' => -1,
        ])->assertUnprocessable()->assertJsonValidationErrors(['key', 'value']);

        $this->postJson('/api/department-lookup-settings', [
            'department_id' => $this->departmentId,
            'label' => 'Valid Key',
            'value' => '1.1234567',
        ])->assertUnprocessable()->assertJsonValidationErrors('value');
    }

    public function test_it_deletes_a_dynamic_setting(): void
    {
        $id = $this->postJson('/api/department-lookup-settings', [
            'department_id' => $this->departmentId,
            'label' => 'Temporary Key',
            'value' => 10,
        ])->assertCreated()->json('id');

        $this->deleteJson('/api/department-lookup-settings/'.$id)->assertNoContent();
        $this->assertDatabaseMissing('department_lookup_settings', ['id' => $id]);
    }

    public function test_view_permission_does_not_allow_mutations(): void
    {
        $existingId = $this->postJson('/api/department-lookup-settings', [
            'department_id' => $this->departmentId,
            'label' => 'Existing Setting',
            'value' => 1,
        ])->assertCreated()->json('id');

        $viewer = User::forceCreate([
            'name' => 'Settings Viewer',
            'email' => 'viewer@example.test',
            'password' => 'password',
        ]);
        DB::table('model_has_permissions')->insert([
            'permission_id' => Permission::where('name', 'view department lookup settings')->value('id'),
            'model_type' => User::class,
            'model_id' => $viewer->id,
        ]);
        Sanctum::actingAs($viewer);

        $this->getJson($this->settingsUrl($this->departmentId))->assertOk();
        $this->postJson('/api/department-lookup-settings', [
            'department_id' => $this->departmentId,
            'label' => 'Driver Sum Insured',
            'value' => 1,
        ])->assertForbidden();

        $this->putJson('/api/department-lookup-settings/'.$existingId, [
            'department_id' => $this->departmentId,
            'label' => 'Driver Sum Insured',
            'value' => 2,
        ])->assertForbidden();
        $this->putJson('/api/department-lookup-settings/general-settings/direct_discount', [
            'value' => 5,
        ])->assertForbidden();
        $this->deleteJson('/api/department-lookup-settings/'.$existingId)->assertForbidden();

        $unauthorized = User::forceCreate([
            'name' => 'Unauthorized User',
            'email' => 'unauthorized@example.test',
            'password' => 'password',
        ]);
        Sanctum::actingAs($unauthorized);
        $this->getJson($this->settingsUrl($this->departmentId))->assertForbidden();
    }

    public function test_add_edit_and_delete_permissions_are_enforced_independently(): void
    {
        $existingId = $this->postJson('/api/department-lookup-settings', [
            'department_id' => $this->departmentId,
            'label' => 'Existing Setting',
            'value' => 10,
        ])->assertCreated()->json('id');

        $addUser = User::forceCreate([
            'name' => 'Department Setting Adder',
            'email' => 'setting-adder@example.test',
            'password' => 'password',
        ]);
        $this->grantPermissions($addUser, ['view department lookup settings', 'add department setting']);
        Sanctum::actingAs($addUser);
        $this->postJson('/api/department-lookup-settings', [
            'department_id' => $this->departmentId,
            'label' => 'Added Setting',
            'value' => 20,
        ])->assertCreated();
        $this->putJson('/api/department-lookup-settings/'.$existingId, [
            'department_id' => $this->departmentId,
            'label' => 'Edited Setting',
            'value' => 30,
        ])->assertForbidden();
        $this->deleteJson('/api/department-lookup-settings/'.$existingId)->assertForbidden();

        $editUser = User::forceCreate([
            'name' => 'Department Setting Editor',
            'email' => 'setting-editor@example.test',
            'password' => 'password',
        ]);
        $this->grantPermissions($editUser, ['view department lookup settings', 'edit department setting']);
        Sanctum::actingAs($editUser);
        $this->putJson('/api/department-lookup-settings/'.$existingId, [
            'department_id' => $this->departmentId,
            'label' => 'Edited Setting',
            'value' => 30,
        ])->assertOk();
        $this->postJson('/api/department-lookup-settings', [
            'department_id' => $this->departmentId,
            'label' => 'Rejected Add',
            'value' => 1,
        ])->assertForbidden();
        $this->deleteJson('/api/department-lookup-settings/'.$existingId)->assertForbidden();

        $deleteUser = User::forceCreate([
            'name' => 'Department Setting Deleter',
            'email' => 'setting-deleter@example.test',
            'password' => 'password',
        ]);
        $this->grantPermissions($deleteUser, ['view department lookup settings', 'delete department setting']);
        Sanctum::actingAs($deleteUser);
        $this->deleteJson('/api/department-lookup-settings/'.$existingId)->assertNoContent();
    }

    public function test_policy_settings_can_read_department_values_without_lookup_management_access(): void
    {
        $this->postJson('/api/department-lookup-settings', [
            'department_id' => $this->departmentId,
            'label' => 'Driver Sum Insured',
            'value' => 500000,
        ])->assertCreated();

        $policyUser = User::forceCreate([
            'name' => 'Policy Settings User',
            'email' => 'policy-settings@example.test',
            'password' => 'password',
        ]);
        DB::table('model_has_permissions')->insert([
            'permission_id' => Permission::where('name', 'view policy')->value('id'),
            'model_type' => User::class,
            'model_id' => $policyUser->id,
        ]);
        Sanctum::actingAs($policyUser);

        $this->getJson('/api/policy/department-lookup-settings?department_id='.$this->departmentId)
            ->assertOk()
            ->assertJsonFragment([
                'label' => 'Driver Sum Insured',
                'key' => 'driver_sum_insured',
                'value' => '500000.000000',
            ]);
    }

    private function createDepartment(string $name): int
    {
        return DB::table('departments')->insertGetId([
            'name' => $name,
            'is_enabled' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function grantPermissions(User $user, array $names): void
    {
        foreach ($names as $name) {
            DB::table('model_has_permissions')->insert([
                'permission_id' => Permission::where('name', $name)->value('id'),
                'model_type' => User::class,
                'model_id' => $user->id,
            ]);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function settingsUrl(int $departmentId): string
    {
        return '/api/department-lookup-settings?department_id='.$departmentId;
    }
}
