<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            if (!Schema::hasColumn('clients', 'kyc_status')) {
                $table->string('kyc_status')->default('remaining')->after('email');
            }
            if (!Schema::hasColumn('clients', 'kyc_verified_at')) {
                $table->timestamp('kyc_verified_at')->nullable()->after('kyc_status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            if (Schema::hasColumn('clients', 'kyc_verified_at')) {
                $table->dropColumn('kyc_verified_at');
            }
            if (Schema::hasColumn('clients', 'kyc_status')) {
                $table->dropColumn('kyc_status');
            }
        });
    }
};
