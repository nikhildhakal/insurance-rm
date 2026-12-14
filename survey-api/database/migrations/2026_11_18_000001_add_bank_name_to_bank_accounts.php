<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bank_accounts', fn (Blueprint $t) => $t->string('bank_name')->nullable()->after('chart_of_account_id'));
    }

    public function down(): void
    {
        Schema::table('bank_accounts', fn (Blueprint $t) => $t->dropColumn('bank_name'));
    }
};
