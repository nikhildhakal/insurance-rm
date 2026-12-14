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

class FieldOfficerTargetBulkSaveTest extends TestCase
{
    private User $actor;

    private int $fieldOfficerId;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'field_officer_target_test',
            'database.connections.field_officer_target_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
            'cache.default' => 'array',
        ]);
        DB::purge('field_officer_target_test');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->timestamps();
            $table->softDeletes();
        });
        (require database_path('migrations/2026_05_17_060209_create_permission_tables.php'))->up();
        Schema::create('field_officers', function (Blueprint $table) {
            $table->id();
            $table->string('name_english');
            $table->softDeletes();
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

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $permission = Permission::create(['name' => 'create client', 'guard_name' => 'sanctum']);
        $this->actor = User::forceCreate([
            'name' => 'Target Administrator',
            'email' => 'target-admin@example.test',
            'password' => 'password',
        ]);
        DB::table('model_has_permissions')->insert([
            'permission_id' => $permission->id,
            'model_type' => User::class,
            'model_id' => $this->actor->id,
        ]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Sanctum::actingAs($this->actor);

        $this->fieldOfficerId = DB::table('field_officers')->insertGetId([
            'name_english' => 'Officer One',
        ]);
    }

    public function test_it_bulk_creates_and_updates_targets_by_field_officer_and_fiscal_year(): void
    {
        $created = $this->postJson('/api/field-officer-targets/bulk', [
            'rows' => [$this->row(['motor' => 100, 'marine' => 50])],
        ])->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.targets.motor', 100)
            ->assertJsonPath('0.field_officer.name_english', 'Officer One')
            ->json();

        $updated = $this->postJson('/api/field-officer-targets/bulk', [
            'rows' => [$this->row(['motor' => 250, 'marine' => 50])],
        ])->assertOk()->assertJsonCount(1)->json();

        $this->assertSame($created[0]['id'], $updated[0]['id']);
        $this->assertSame(250, $updated[0]['targets']['motor']);
        $this->assertSame($this->actor->id, $updated[0]['updated_by']['id']);
        $this->assertDatabaseCount('field_officer_targets', 1);
    }

    public function test_it_rejects_duplicate_or_invalid_rows_without_saving(): void
    {
        $this->postJson('/api/field-officer-targets/bulk', [
            'rows' => [
                $this->row(['motor' => 100]),
                $this->row(['motor' => 200]),
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors('rows.1.field_officer_id');
        $this->assertDatabaseCount('field_officer_targets', 0);

        $this->postJson('/api/field-officer-targets/bulk', [
            'rows' => [
                $this->row(['motor' => 100]),
                [...$this->row(['motor' => -1]), 'field_officer_id' => 999],
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors([
            'rows.1.field_officer_id',
            'rows.1.targets.motor',
        ]);
        $this->assertDatabaseCount('field_officer_targets', 0);
    }

    private function row(array $targets): array
    {
        return [
            'field_officer_id' => $this->fieldOfficerId,
            'fiscal_year' => '2083/84',
            'targets' => $targets,
        ];
    }
}
