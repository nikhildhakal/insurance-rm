<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('clients', 'code')) {
            Schema::table('clients', function (Blueprint $table) {
                $table->string('code')->nullable()->after('c_name');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('clients', 'code')) {
            Schema::table('clients', function (Blueprint $table) {
                $table->dropColumn('code');
            });
        }
    }
};
