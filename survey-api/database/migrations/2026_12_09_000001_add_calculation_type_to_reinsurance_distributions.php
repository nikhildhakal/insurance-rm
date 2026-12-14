<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reinsurance_distributions', function (Blueprint $table) {
            $table->string('calculation_type')->nullable()->after('section');
        });
    }

    public function down(): void
    {
        Schema::table('reinsurance_distributions', function (Blueprint $table) {
            $table->dropColumn('calculation_type');
        });
    }
};
