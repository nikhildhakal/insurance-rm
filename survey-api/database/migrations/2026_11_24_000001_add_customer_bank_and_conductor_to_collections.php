<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Customer's own bank details for the instrument they paid with (Cheque / Bank Advice).
        Schema::table('premium_collection_payments', function (Blueprint $t) {
            $t->string('bank')->nullable();
            $t->string('bank_account_number')->nullable();
            $t->string('bank_account_name')->nullable();
        });

        Schema::table('deposit_collections', function (Blueprint $t) {
            $t->string('cheque_number')->nullable();
            $t->date('cheque_date')->nullable();
            $t->string('bank')->nullable();
            $t->string('bank_account_number')->nullable();
            $t->string('bank_account_name')->nullable();
            $t->string('first_name')->nullable();
            $t->string('middle_name')->nullable();
            $t->string('last_name')->nullable();
            $t->string('gender', 20)->nullable();
            $t->string('contact')->nullable();
            $t->string('address')->nullable();
            $t->string('citizenship_no')->nullable();
            $t->string('occupation')->nullable();
            $t->string('father_name')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('premium_collection_payments', fn (Blueprint $t) => $t->dropColumn(['bank', 'bank_account_number', 'bank_account_name']));
        Schema::table('deposit_collections', fn (Blueprint $t) => $t->dropColumn([
            'cheque_number', 'cheque_date', 'bank', 'bank_account_number', 'bank_account_name',
            'first_name', 'middle_name', 'last_name', 'gender', 'contact', 'address', 'citizenship_no', 'occupation', 'father_name',
        ]));
    }
};
