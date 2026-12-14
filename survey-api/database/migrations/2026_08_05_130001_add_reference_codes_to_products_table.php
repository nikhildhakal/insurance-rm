<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'department_code')) {
                $table->string('department_code')->nullable()->after('id')->index();
            }
            if (!Schema::hasColumn('products', 'product_code')) {
                $table->string('product_code')->nullable()->after('department_code')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'product_code')) {
                $table->dropIndex(['product_code']);
                $table->dropColumn('product_code');
            }
            if (Schema::hasColumn('products', 'department_code')) {
                $table->dropIndex(['department_code']);
                $table->dropColumn('department_code');
            }
        });
    }
};
