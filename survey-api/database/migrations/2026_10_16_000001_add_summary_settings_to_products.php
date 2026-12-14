<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('products', 'summary_settings')) {
            Schema::table('products', function (Blueprint $table) {
                $table->json('summary_settings')->nullable()->after('schedule_settings');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('products', 'summary_settings')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('summary_settings');
            });
        }
    }
};
