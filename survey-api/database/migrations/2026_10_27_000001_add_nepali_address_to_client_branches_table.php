<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('client_branches', function (Blueprint $table) {
            $table->string('branch_address_np')->nullable()->after('branch_address');
        });
    }

    public function down(): void
    {
        Schema::table('client_branches', function (Blueprint $table) {
            $table->dropColumn('branch_address_np');
        });
    }
};
