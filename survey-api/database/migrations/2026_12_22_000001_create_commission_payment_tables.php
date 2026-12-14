<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commission_payments', function (Blueprint $t) {
            $t->id();
            $t->string('voucher_no')->unique();
            $t->unsignedBigInteger('agent_id')->index();
            $t->unsignedBigInteger('branch_id')->nullable()->index();
            $t->unsignedBigInteger('fiscal_year_id')->nullable()->index();
            $t->date('payment_date');
            $t->decimal('total_commission', 15, 2);
            $t->decimal('total_tds', 15, 2);
            $t->decimal('total_net', 15, 2);
            $t->unsignedBigInteger('created_by');
            $t->timestamps();
        });

        Schema::create('commission_payment_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('commission_payment_id')->constrained('commission_payments')->cascadeOnDelete();
            $t->unsignedBigInteger('policy_id')->unique(); // a policy's commission is paid once, in full
            foreach (['actual_premium', 'premium', 'commission', 'tds', 'net'] as $column) {
                $t->decimal($column, 15, 2);
            }
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commission_payment_items');
        Schema::dropIfExists('commission_payments');
    }
};
