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

class TypedLookupTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'typed_lookup_test',
            'database.connections.typed_lookup_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
            'cache.default' => 'array',
        ]);
        DB::purge('typed_lookup_test');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->timestamps();
            $table->softDeletes();
        });
        (require database_path('migrations/2026_05_17_060209_create_permission_tables.php'))->up();
        (require database_path('migrations/2026_08_04_064910_create_lookup_types_table.php'))->up();
        (require database_path('migrations/2026_08_04_064910_create_lookup_values_table.php'))->up();
        (require database_path('migrations/2026_09_18_070509_add_use_nepali_to_lookup_types_table.php'))->up();
        (require database_path('migrations/2026_10_13_000001_add_typed_values_to_lookup_types_table.php'))->up();
        (require database_path('migrations/2026_11_17_000001_create_endorsement_numbers_table.php'))->up();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach (['manage lookup types', 'view policy'] as $name) {
            Permission::create(['name' => $name, 'guard_name' => 'sanctum']);
        }

        $actor = User::forceCreate([
            'name' => 'Lookup Administrator',
            'email' => 'lookups@example.test',
            'password' => 'password',
        ]);
        foreach (Permission::all() as $permission) {
            DB::table('model_has_permissions')->insert([
                'permission_id' => $permission->id,
                'model_type' => User::class,
                'model_id' => $actor->id,
            ]);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Sanctum::actingAs($actor);
    }

    public function test_existing_select_contract_remains_compatible(): void
    {
        $type = $this->postJson('/api/admin/lookup-types', [
            'code' => 'vehicle_type',
            'label' => 'Vehicle Type',
            'use_nepali' => true,
        ])->assertCreated()
            ->assertJsonPath('value_type', 'select')
            ->assertJsonPath('fixed_value', null);

        $this->postJson('/api/admin/lookup-values', [
            'lookup_type_id' => $type->json('id'),
            'value_en' => 'Private',
            'value_np' => 'निजी',
            'sort_order' => 1,
        ])->assertCreated();

        $this->getJson('/api/lookups/vehicle_type')
            ->assertOk()
            ->assertJsonPath('0.value_en', 'Private');

        $this->putJson('/api/admin/lookup-types/'.$type->json('id'), [
            'label' => 'Vehicle Type',
            'value_type' => 'number',
            'fixed_value' => 10,
        ])->assertUnprocessable()->assertJsonValidationErrors('value_type');

        $emptyType = $this->postJson('/api/admin/lookup-types', [
            'code' => 'empty_select',
            'label' => 'Empty Select',
        ])->assertCreated();
        $this->putJson('/api/admin/lookup-types/'.$emptyType->json('id'), [
            'label' => 'Converted Number',
            'value_type' => 'number',
            'fixed_value' => 10,
        ])->assertOk()->assertJsonPath('value_type', 'number');
    }

    public function test_fixed_types_are_validated_and_return_typed_policy_tokens(): void
    {
        $number = $this->createFixedLookup('minimum_premium', 'Minimum Premium', 'number', '-25.5');
        $percent = $this->createFixedLookup('tax_rate', 'Tax Rate', 'percent', '13');
        $text = $this->createFixedLookup('policy_note', 'Policy Note', 'text', 'Approved wording');
        $inactive = $this->createFixedLookup('inactive_rate', 'Inactive Rate', 'number', '5');
        $this->putJson('/api/admin/lookup-types/'.$inactive, [
            'label' => 'Inactive Rate',
            'value_type' => 'number',
            'fixed_value' => '5',
            'is_active' => false,
        ])->assertOk();

        $this->postJson('/api/admin/lookup-types', [
            'code' => 'invalid_percent',
            'label' => 'Invalid Percent',
            'value_type' => 'percent',
            'fixed_value' => 100.01,
        ])->assertUnprocessable()->assertJsonValidationErrors('fixed_value');
        $this->postJson('/api/admin/lookup-types', [
            'code' => 'invalid_number',
            'label' => 'Invalid Number',
            'value_type' => 'number',
            'fixed_value' => 'not-a-number',
        ])->assertUnprocessable()->assertJsonValidationErrors('fixed_value');
        $this->postJson('/api/admin/lookup-types', [
            'code' => 'empty_text',
            'label' => 'Empty Text',
            'value_type' => 'text',
            'fixed_value' => '',
        ])->assertUnprocessable()->assertJsonValidationErrors('fixed_value');

        $this->postJson('/api/admin/lookup-values', [
            'lookup_type_id' => $number,
            'value_en' => 'Not allowed',
        ])->assertUnprocessable()->assertJsonValidationErrors('lookup_type_id');

        $this->getJson('/api/lookups/tax_rate')->assertUnprocessable();

        $this->getJson('/api/policy/fixed-lookups')
            ->assertOk()
            ->assertJsonFragment([
                'id' => $percent,
                'code' => 'tax_rate',
                'value_type' => 'percent',
                'value' => 13,
                'token' => '@lookup_tax_rate',
            ])
            ->assertJsonFragment([
                'id' => $text,
                'value' => 'Approved wording',
                'token' => '@lookup_policy_note',
            ])
            ->assertJsonFragment([
                'id' => $number,
                'value' => -25.5,
            ])
            ->assertJsonMissing(['code' => 'inactive_rate']);
    }

    public function test_fixed_values_can_be_edited_but_populated_fixed_types_cannot_change_type(): void
    {
        $id = $this->createFixedLookup('service_fee', 'Service Fee', 'number', '10');

        $this->putJson('/api/admin/lookup-types/'.$id, [
            'label' => 'Updated Service Fee',
            'value_type' => 'number',
            'fixed_value' => '12.75',
        ])->assertOk()
            ->assertJsonPath('label', 'Updated Service Fee')
            ->assertJsonPath('fixed_value', '12.75');

        $this->putJson('/api/admin/lookup-types/'.$id, [
            'label' => 'Updated Service Fee',
            'value_type' => 'text',
            'fixed_value' => 'Changed type',
        ])->assertUnprocessable()->assertJsonValidationErrors('value_type');

        $this->deleteJson('/api/admin/lookup-types/'.$id)->assertNoContent();
        $this->assertDatabaseMissing('lookup_types', ['id' => $id]);
    }

    public function test_endorsement_numbers_support_unique_numeric_codes_and_crud(): void
    {
        $created = $this->postJson('/api/admin/endorsement-numbers', [
            'code' => 101,
            'name' => 'Change of Address',
        ])->assertCreated()
            ->assertJsonPath('code', 101)
            ->assertJsonPath('name', 'Change of Address');

        $id = $created->json('id');

        $this->postJson('/api/admin/endorsement-numbers', [
            'code' => 101,
            'name' => 'Duplicate Code',
        ])->assertUnprocessable()->assertJsonValidationErrors('code');

        $this->putJson('/api/admin/endorsement-numbers/'.$id, [
            'code' => 202,
            'name' => 'Updated Endorsement',
        ])->assertOk()
            ->assertJsonPath('code', 202)
            ->assertJsonPath('name', 'Updated Endorsement');

        $this->getJson('/api/admin/endorsement-numbers')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $id);

        $this->deleteJson('/api/admin/endorsement-numbers/'.$id)->assertNoContent();
        $this->assertDatabaseMissing('endorsement_numbers', ['id' => $id]);

        $this->postJson('/api/admin/endorsement-numbers', [
            'code' => 'not-a-number',
            'name' => 'Invalid Code',
        ])->assertUnprocessable()->assertJsonValidationErrors('code');
    }

    private function createFixedLookup(string $code, string $label, string $type, string $value): int
    {
        return $this->postJson('/api/admin/lookup-types', [
            'code' => $code,
            'label' => $label,
            'value_type' => $type,
            'fixed_value' => $value,
        ])->assertCreated()->json('id');
    }
}
