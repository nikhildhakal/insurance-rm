<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('departments')) {
            Schema::create('departments', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
                $table->string('name_np')->nullable();
                $table->timestamps();
            });
        }

        DB::table('products')->select('department_name', 'department_name_np')->distinct()->get()->each(function ($row) {
            DB::table('departments')->updateOrInsert(
                ['name' => $row->department_name],
                ['name_np' => $row->department_name_np, 'created_at' => now(), 'updated_at' => now()]
            );
        });

        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'department_id')) {
                $table->foreignId('department_id')->nullable()->after('id')->constrained('departments')->nullOnDelete();
            }
            if (Schema::hasColumn('products', 'class_name') && !Schema::hasColumn('products', 'product_name')) {
                $table->renameColumn('class_name', 'product_name');
            }
            if (Schema::hasColumn('products', 'class_name_np') && !Schema::hasColumn('products', 'product_name_np')) {
                $table->renameColumn('class_name_np', 'product_name_np');
            }
        });

        DB::table('products')->orderBy('id')->get()->each(function ($product) {
            $department = DB::table('departments')->where('name', $product->department_name)->first();
            DB::table('products')->where('id', $product->id)->update(['department_id' => $department?->id]);
        });

        Schema::table('policy_mcy_options', function (Blueprint $table) {
            if (!Schema::hasColumn('policy_mcy_options', 'department_id')) {
                $table->foreignId('department_id')->nullable()->after('id')->constrained('departments')->nullOnDelete();
            }
            if (!Schema::hasColumn('policy_mcy_options', 'product_id')) {
                $table->foreignId('product_id')->nullable()->after('department_id')->constrained('products')->nullOnDelete();
            }
        });

        $motor = DB::table('departments')->where('name', 'Motor Insurance')->first();
        $motorcycle = DB::table('products')->where('product_code', Str::slug('Motor Insurance-Motorcycle InsurancePolicy'))->first();

        if ($motor && $motorcycle) {
            DB::table('policy_mcy_options')->whereNull('department_id')->update([
                'department_id' => $motor->id,
                'product_id' => $motorcycle->id,
            ]);
        }

        Schema::table('policy_mcy_options', function (Blueprint $table) {
            if ($this->indexExists('policy_mcy_options', 'policy_mcy_options_field_key_value_unique')) {
                $table->dropUnique('policy_mcy_options_field_key_value_unique');
            }
            if (!$this->indexExists('policy_mcy_options', 'policy_mcy_options_scope_field_value_unique')) {
                $table->unique(['department_id', 'product_id', 'field_key', 'value'], 'policy_mcy_options_scope_field_value_unique');
            }
        });

        DB::table('policies')->whereNotNull('department_id')->get()->each(function ($policy) {
            $product = DB::table('products')->where('id', $policy->department_id)->first();
            if ($product?->department_id) {
                DB::table('policies')->where('id', $policy->id)->update(['department_id' => $product->department_id]);
            }
        });

        Schema::table('policies', function (Blueprint $table) {
            if ($this->foreignExists('policies', 'policies_department_id_foreign')) {
                $table->dropForeign(['department_id']);
            }
            if (!$this->foreignExists('policies', 'policies_department_id_foreign')) {
                $table->foreign('department_id')->references('id')->on('departments')->nullOnDelete();
            }
            if (Schema::hasColumn('policies', 'class_id') && !Schema::hasColumn('policies', 'product_id')) {
                $table->renameColumn('class_id', 'product_id');
            }
        });

        Schema::dropIfExists('policy_rate_rules');
        Schema::create('policy_rate_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('field_key');
            $table->string('risk_description');
            $table->decimal('rate', 12, 4)->nullable();
            $table->string('rate_type')->default('percent');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['product_id', 'field_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('policy_rate_rules');

        Schema::table('policies', function (Blueprint $table) {
            $table->dropForeign(['department_id']);
            $table->foreign('department_id')->references('id')->on('products')->nullOnDelete();
            if (Schema::hasColumn('policies', 'product_id') && !Schema::hasColumn('policies', 'class_id')) {
                $table->renameColumn('product_id', 'class_id');
            }
        });

        if (Schema::hasTable('policy_mcy_options')) {
            Schema::table('policy_mcy_options', function (Blueprint $table) {
                if ($this->indexExists('policy_mcy_options', 'policy_mcy_options_scope_field_value_unique')) {
                    $table->dropUnique('policy_mcy_options_scope_field_value_unique');
                }
                if (!$this->indexExists('policy_mcy_options', 'policy_mcy_options_field_key_value_unique')) {
                    $table->unique(['field_key', 'value']);
                }
                if (Schema::hasColumn('policy_mcy_options', 'product_id')) {
                    $table->dropConstrainedForeignId('product_id');
                }
                if (Schema::hasColumn('policy_mcy_options', 'department_id')) {
                    $table->dropConstrainedForeignId('department_id');
                }
            });
        }

        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'product_name') && !Schema::hasColumn('products', 'class_name')) {
                $table->renameColumn('product_name', 'class_name');
            }
            if (Schema::hasColumn('products', 'product_name_np') && !Schema::hasColumn('products', 'class_name_np')) {
                $table->renameColumn('product_name_np', 'class_name_np');
            }
            if (Schema::hasColumn('products', 'department_id')) {
                $table->dropConstrainedForeignId('department_id');
            }
        });

        Schema::dropIfExists('departments');
    }

    private function indexExists(string $table, string $index): bool
    {
        return !empty(DB::select('SHOW INDEX FROM `' . $table . '` WHERE Key_name = ?', [$index]));
    }

    private function foreignExists(string $table, string $foreign): bool
    {
        return !empty(DB::select(
            'SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_NAME = ?',
            [$table, $foreign]
        ));
    }
};
