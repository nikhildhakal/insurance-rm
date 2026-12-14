<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('client_kyc_details', function (Blueprint $table) {
            $table->string('marital_status')->nullable();
            $table->string('marital_status_other')->nullable();
            $table->string('religion')->nullable();
            $table->string('religion_other')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('client_kyc_details', function (Blueprint $table) {
            $table->dropColumn(['marital_status', 'marital_status_other', 'religion', 'religion_other']);
        });
    }
};
