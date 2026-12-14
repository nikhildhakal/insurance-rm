<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('policies', function (Blueprint $table) {
            if (!Schema::hasColumn('policies', 'verified_at')) {
                $table->timestamp('verified_at')->nullable()->after('warranties');
            }

            if (!Schema::hasColumn('policies', 'status')) {
                $table->unsignedTinyInteger('status')->default(0)->after('verified_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('policies', function (Blueprint $table) {
            if (Schema::hasColumn('policies', 'status')) {
                $table->dropColumn('status');
            }

            if (Schema::hasColumn('policies', 'verified_at')) {
                $table->dropColumn('verified_at');
            }
        });
    }
};
