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
        try {
            Schema::table('products', function (Blueprint $table) {
                $table->dropUnique('products_product_code_unique');
            });
        } catch (Throwable) {
            try {
                Schema::table('products', function (Blueprint $table) {
                    $table->dropIndex(['product_code']);
                });
            } catch (Throwable) {
                // Index may not exist on fresh installs.
            }
        }

        $products = DB::table('products')->orderBy('id')->get();
        $seen = [];

        foreach ($products as $product) {
            $departmentCode = $product->department_code ?: Str::slug($product->department_name);
            $productCode = $product->product_code ?: Str::slug($product->department_name . '-' . $product->name);
            $key = strtolower(trim($departmentCode . '|' . $productCode));

            if (isset($seen[$key])) {
                DB::table('products')->where('id', $product->id)->update([
                    'deleted_at' => now(),
                    'updated_at' => now(),
                ]);
                continue;
            }

            $seen[$key] = true;
            DB::table('products')->where('id', $product->id)->update([
                'department_code' => $departmentCode,
                'product_code' => $productCode,
            ]);
        }

        Schema::table('products', function (Blueprint $table) {
            $table->unique('product_code');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique(['product_code']);
        });
    }
};
