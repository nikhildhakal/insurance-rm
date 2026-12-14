<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('policy_mcy_options', function (Blueprint $table) {
            if (!Schema::hasColumn('policy_mcy_options', 'meta')) {
                $table->json('meta')->nullable()->after('value');
            }
        });
    }

    public function down(): void
    {
        Schema::table('policy_mcy_options', function (Blueprint $table) {
            if (Schema::hasColumn('policy_mcy_options', 'meta')) {
                $table->dropColumn('meta');
            }
        });
    }
};
