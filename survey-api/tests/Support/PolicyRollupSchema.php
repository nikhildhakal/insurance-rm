<?php

namespace Tests\Support;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** In-memory SQLite schema for roll-up, renewal and expiry tests. */
trait PolicyRollupSchema
{
    protected function bootRollupDatabase(): void
    {
        config([
            'database.default' => 'policy_rollup_test',
            'database.connections.policy_rollup_test' => [
                'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => false,
            ],
        ]);
        DB::purge('policy_rollup_test');

        Schema::create('policies', function (Blueprint $table) {
            $table->id();
            foreach (['client_id', 'parent_policy_id', 'department_id', 'product_id', 'branch_id', 'fiscal_year_id',
                'agent_id', 'created_by', 'updated_by', 'approved_by'] as $column) {
                $table->unsignedBigInteger($column)->nullable();
            }
            foreach (['policy_number', 'endorsement_no', 'document_no', 'document_type', 'policy_type',
                'endorsement_type', 'type_of_coverage'] as $column) {
                $table->string($column)->nullable();
            }
            foreach (['policy_data', 'policy_summary', 'warranties'] as $column) {
                $table->text($column)->nullable();
            }
            foreach (['issue_date_ad', 'policy_period_from', 'policy_period_to'] as $column) {
                $table->date($column)->nullable();
            }
            $table->unsignedInteger('status')->default(0);
            $table->boolean('is_pending')->default(false);
            foreach (['verified_at', 'approved_at', 'credit_note_generated_at', 'created_at', 'updated_at', 'deleted_at'] as $column) {
                $table->timestamp($column)->nullable();
            }
        });
        Schema::create('policy_documents', function (Blueprint $table) {
            $table->id();
            foreach (['policy_id', 'client_id', 'created_by'] as $column) {
                $table->unsignedBigInteger($column)->nullable();
            }
            foreach (['policy_number', 'document_no', 'document_type', 'policy_type', 'endorsement_type'] as $column) {
                $table->string($column)->nullable();
            }
            $table->text('document_data')->nullable();
            $table->timestamps();
        });
        Schema::create('numbering_settings', function (Blueprint $table) {
            $table->id();
            $table->string('type');
            $table->text('components')->nullable();
            $table->text('codes')->nullable();
            $table->string('separator')->default('/');
            $table->unsignedInteger('sequence_length')->default(6);
            $table->timestamps();
        });
        Schema::create('numbering_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->unsignedBigInteger('current_value');
            $table->timestamps();
        });
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->string('branch_code')->nullable();
            $table->string('branch_name_english')->nullable();
            $table->boolean('disabled')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('code')->nullable();
            $table->string('name')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('department_id')->nullable();
            $table->string('product_name')->nullable();
            $table->string('product_code')->nullable();
            $table->string('short_form')->nullable();
            $table->longText('policy_form_fields')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('fiscal_years', function (Blueprint $table) {
            $table->id();
            $table->string('fiscal_year');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->boolean('is_default')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('lookup_types', function (Blueprint $table) {
            $table->id();
            $table->string('code');
        });
        Schema::create('lookup_values', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('lookup_type_id');
            $table->string('code')->nullable();
            $table->string('value_en')->nullable();
            $table->boolean('is_active')->default(true);
        });
        Schema::create('department_lookup_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('department_id');
            $table->string('key');
            $table->decimal('value', 20, 6);
        });
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->boolean('disabled')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });
        foreach (['user_profiles', 'surveyor_profiles'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->timestamps();
                $table->softDeletes();
            });
        }
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name')->default('web');
        });
        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->unsignedBigInteger('model_id');
            $table->string('model_type');
        });
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('c_name')->nullable();
            $table->string('c_phone')->nullable();
            $table->softDeletes();
        });
        Schema::create('client_kyc_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('client_id');
            $table->string('name_en')->nullable();
            $table->string('mobile_number')->nullable();
            $table->string('phone_no')->nullable();
        });
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
        Schema::create('setup_histories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            foreach (['module', 'action', 'subject_type', 'ip_address'] as $column) {
                $table->string($column)->nullable();
            }
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->text('old_values')->nullable();
            $table->text('new_values')->nullable();
            $table->timestamp('created_at')->nullable();
        });
        (require database_path('migrations/2026_12_12_000001_create_policy_rollup_and_expiry_tables.php'))->up();

        DB::table('branches')->insert([
            ['id' => 1, 'branch_code' => '101', 'branch_name_english' => 'Head Office'],
            ['id' => 2, 'branch_code' => '102', 'branch_name_english' => 'Pokhara'],
        ]);
        DB::table('fiscal_years')->insert(['id' => 1, 'fiscal_year' => '2083-084']);
        DB::table('roles')->insert([['id' => 1, 'name' => 'super_admin'], ['id' => 2, 'name' => 'branch_office']]);
    }

    protected function makeUser(int $id, int $roleId, ?int $branchId = null, bool $disabled = false): User
    {
        DB::table('users')->insert(['id' => $id, 'name' => "User $id", 'branch_id' => $branchId, 'disabled' => $disabled]);
        DB::table('model_has_roles')->insert(['role_id' => $roleId, 'model_id' => $id, 'model_type' => User::class]);

        return User::findOrFail($id);
    }

    protected function insertPolicy(array $attributes, array $data = []): int
    {
        return DB::table('policies')->insertGetId($attributes + [
            'client_id' => 1, 'department_id' => 1, 'product_id' => 1, 'branch_id' => 1, 'fiscal_year_id' => 1,
            'policy_type' => 'fresh_policy', 'document_type' => 'draft', 'status' => 1,
            'verified_at' => now(), 'policy_period_from' => now()->subYear()->addDays(10)->toDateString(),
            'policy_period_to' => now()->addDays(10)->toDateString(),
            'policy_data' => json_encode($data),
        ]);
    }

    protected function publishRules(int $productId, array $analysis, array $rules): void
    {
        $settingId = DB::table('policy_rollup_settings')->insertGetId([
            'product_id' => $productId, 'version' => 1, 'status' => 'published',
        ]);
        foreach ($analysis['fields'] as $id => $info) {
            DB::table('policy_rollup_field_rules')->insert([
                'setting_id' => $settingId, 'table_key' => $info['table_key'], 'field_key' => $info['field_key'],
                'rule' => $rules[$id], 'show_on_expiry' => $info['show_on_expiry'],
            ]);
        }
    }
}
