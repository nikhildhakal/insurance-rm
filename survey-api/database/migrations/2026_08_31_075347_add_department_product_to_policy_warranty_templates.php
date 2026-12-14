<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('policy_warranty_templates', function (Blueprint $table) {
            $table->foreignId('department_id')->nullable()->after('field_key')->constrained()->nullOnDelete();
            $table->foreignId('product_id')->nullable()->after('department_id')->constrained()->nullOnDelete();
        });

        // Assign first available IDs to existing records
        $deptId = DB::table('departments')->value('id');
        $prodId = DB::table('products')->value('id');

        if ($deptId && $prodId) {
            DB::table('policy_warranty_templates')
                ->whereNull('department_id')
                ->whereNull('product_id')
                ->update([
                    'department_id' => $deptId,
                    'product_id' => $prodId
                ]);
        }
    }

    public function down(): void
    {
        Schema::table('policy_warranty_templates', function (Blueprint $table) {
            $table->dropForeign(['department_id']);
            $table->dropForeign(['product_id']);
            $table->dropColumn(['department_id', 'product_id']);
        });
    }
};
