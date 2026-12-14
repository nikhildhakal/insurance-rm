<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->boolean('is_enabled')->default(true)->after('name_np');
            $table->text('remarks')->nullable()->after('is_enabled');
            $table->foreignId('enabled_disabled_by')
                ->nullable()
                ->after('remarks')
                ->constrained('users')
                ->nullOnDelete();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->boolean('is_enabled')->default(true)->after('product_name_np');
            $table->text('remarks')->nullable()->after('is_enabled');
            $table->foreignId('enabled_disabled_by')
                ->nullable()
                ->after('remarks')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('enabled_disabled_by');
            $table->dropColumn(['is_enabled', 'remarks']);
        });

        Schema::table('departments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('enabled_disabled_by');
            $table->dropColumn(['is_enabled', 'remarks']);
        });
    }
};
