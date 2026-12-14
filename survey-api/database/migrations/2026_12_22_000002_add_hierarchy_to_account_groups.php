<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Account sub types become ledger groups that can nest; groups and ledgers can be ordered by hand. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('account_sub_types', function (Blueprint $table) {
            $table->foreignId('parent_id')->nullable()->constrained('account_sub_types')->restrictOnDelete();
            $table->unsignedInteger('sort_order')->nullable();
        });
        Schema::table('chart_of_accounts', function (Blueprint $table) {
            $table->unsignedInteger('sort_order')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('account_sub_types', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parent_id');
            $table->dropColumn('sort_order');
        });
        Schema::table('chart_of_accounts', function (Blueprint $table) {
            $table->dropColumn('sort_order');
        });
    }
};
