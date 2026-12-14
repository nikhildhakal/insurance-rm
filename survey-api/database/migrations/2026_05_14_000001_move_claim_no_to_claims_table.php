<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('claims', function (Blueprint $table) {
            $table->string('claim_no')->nullable()->after('id');
            $table->dropColumn('policy_number');
        });

        Schema::table('policy_details', function (Blueprint $table) {
            $table->dropColumn('claim_no');
        });
    }

    public function down(): void
    {
        Schema::table('policy_details', function (Blueprint $table) {
            $table->string('claim_no')->nullable()->after('policy_no');
        });

        Schema::table('claims', function (Blueprint $table) {
            $table->dropColumn('claim_no');
            $table->string('policy_number')->nullable()->after('insurer');
        });
    }
};
