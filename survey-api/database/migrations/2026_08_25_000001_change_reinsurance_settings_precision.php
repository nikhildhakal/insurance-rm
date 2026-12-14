<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reinsurance_settings', function (Blueprint $table) {
            $table->decimal('direct_cession_maximum_si_limit', 18, 4)->nullable()->change();
            $table->decimal('retention', 18, 4)->nullable()->change();
            $table->decimal('quota_share_maximum_si_limit', 18, 4)->nullable()->change();
            $table->decimal('surplus', 18, 4)->nullable()->change();
            $table->decimal('total_treaty_limit', 18, 4)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('reinsurance_settings', function (Blueprint $table) {
            $table->decimal('direct_cession_maximum_si_limit', 18, 2)->nullable()->change();
            $table->decimal('retention', 18, 2)->nullable()->change();
            $table->decimal('quota_share_maximum_si_limit', 18, 2)->nullable()->change();
            $table->decimal('surplus', 18, 2)->nullable()->change();
            $table->decimal('total_treaty_limit', 18, 2)->nullable()->change();
        });
    }
};
