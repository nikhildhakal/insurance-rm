<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('products', 'class_id')) {
            return;
        }

        Schema::table('products', function (Blueprint $table) {
            if ($this->indexExists('products', 'products_class_id_unique')) {
                $table->dropUnique('products_class_id_unique');
            }
            if ($this->indexExists('products', 'products_class_id_index')) {
                $table->dropIndex('products_class_id_index');
            }
            $table->dropColumn('class_id');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'class_id')) {
                $table->unsignedBigInteger('class_id')->nullable()->after('department_id')->index();
            }
        });
    }

    private function indexExists(string $table, string $index): bool
    {
        return !empty(DB::select('SHOW INDEX FROM `' . $table . '` WHERE Key_name = ?', [$index]));
    }
};
