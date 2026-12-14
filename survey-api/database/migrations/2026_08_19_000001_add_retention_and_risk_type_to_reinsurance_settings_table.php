<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reinsurance_settings', function (Blueprint $table) {
            $table->string('risk_type')->nullable()->after('year');
            $table->decimal('retention_percentage', 10, 4)->nullable()->after('retention');
            $table->decimal('retention_maximum_si_limit', 18, 4)->nullable()->after('retention_percentage');
        });
    }

    public function down(): void
    {
        Schema::table('reinsurance_settings', function (Blueprint $table) {
            $table->dropColumn([
                'risk_type',
                'retention_percentage',
                'retention_maximum_si_limit',
            ]);
        });
    }
};
