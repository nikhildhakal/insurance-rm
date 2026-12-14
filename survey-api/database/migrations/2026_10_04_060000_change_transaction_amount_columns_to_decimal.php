<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->decimal('debit_amount', 18, 2)->nullable()->change();
            $table->decimal('credit_amount', 18, 2)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->float('debit_amount')->nullable()->change();
            $table->float('credit_amount')->nullable()->change();
        });
    }
};
