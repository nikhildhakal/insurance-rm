<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reinsurance_companies', function (Blueprint $table) {
            $table->string('party_type')->nullable()->after('id')->index();
        });
    }

    public function down(): void
    {
        Schema::table('reinsurance_companies', function (Blueprint $table) {
            $table->dropColumn('party_type');
        });
    }
};
