<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('client_kyc_details', function (Blueprint $table) {
            $table->string('tole_np')->nullable()->after('tole');
        });
    }

    public function down(): void
    {
        Schema::table('client_kyc_details', function (Blueprint $table) {
            $table->dropColumn('tole_np');
        });
    }
};
