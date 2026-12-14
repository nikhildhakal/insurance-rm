<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('bank_accounts') || ! Schema::hasColumn('bank_accounts', 'bank_id')) {
            return;
        }

        Schema::table('bank_accounts', function (Blueprint $table) {
            $table->dropUnique('bank_accounts_bank_number_unique');
            $table->dropIndex('bank_accounts_active_bank_index');
            $table->dropColumn('bank_id');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('bank_accounts') || Schema::hasColumn('bank_accounts', 'bank_id')) {
            return;
        }

        Schema::table('bank_accounts', function (Blueprint $table) {
            $table->unsignedBigInteger('bank_id')->nullable();
            $table->unique(['bank_id', 'account_number'], 'bank_accounts_bank_number_unique');
            $table->index(['is_active', 'bank_id'], 'bank_accounts_active_bank_index');
        });
    }
};
