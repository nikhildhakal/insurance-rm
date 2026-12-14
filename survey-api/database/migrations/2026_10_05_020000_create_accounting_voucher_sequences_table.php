<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_voucher_sequences', function (Blueprint $table) {
            $table->date('voucher_date')->primary();
            $table->unsignedBigInteger('last_serial')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_voucher_sequences');
    }
};
