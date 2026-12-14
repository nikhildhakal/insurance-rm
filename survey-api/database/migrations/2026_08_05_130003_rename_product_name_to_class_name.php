<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'name')) {
                $table->renameColumn('name', 'class_name');
            }
            if (Schema::hasColumn('products', 'name_np')) {
                $table->renameColumn('name_np', 'class_name_np');
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'class_name')) {
                $table->renameColumn('class_name', 'name');
            }
            if (Schema::hasColumn('products', 'class_name_np')) {
                $table->renameColumn('class_name_np', 'name_np');
            }
        });
    }
};
