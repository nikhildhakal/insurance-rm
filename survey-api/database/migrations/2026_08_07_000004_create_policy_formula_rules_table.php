<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('policy_formula_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('field_key');
            $table->string('particular');
            $table->string('input_key');
            $table->string('section')->default('comprehensive');
            $table->string('rule_type')->default('tier');
            $table->json('formula_config');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['product_id', 'field_key']);
        });

        $product = DB::table('products')
            ->where('product_name', 'like', '%Motorcycle%')
            ->first();

        if ($product?->department_id) {
            DB::table('policy_formula_rules')->insert([
                'department_id' => $product->department_id,
                'product_id' => $product->id,
                'field_key' => 'cc_of_motorcycle',
                'particular' => 'CC of Motorcycle',
                'input_key' => 'cubic_capacity_cc',
                'section' => 'comprehensive',
                'rule_type' => 'tier',
                'formula_config' => json_encode([
                    'tiers' => [
                        ['max' => 149, 'amount' => 1500],
                        ['min' => 150, 'max' => 250, 'amount' => 1700],
                        ['min' => 251, 'amount' => 1900],
                    ],
                ]),
                'sort_order' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('policy_formula_rules');
    }
};
