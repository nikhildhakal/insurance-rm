<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deposit_collections', function (Blueprint $t) {
            $t->id();
            $t->string('receipt_no')->unique();
            $t->foreignId('premium_collection_id')->unique()->constrained('premium_collections')->cascadeOnDelete();
            $t->foreignId('tax_invoice_id')->constrained('tax_invoices')->cascadeOnDelete();
            $t->foreignId('policy_id')->constrained('policies')->cascadeOnDelete();
            $t->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $t->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $t->foreignId('fiscal_year_id')->nullable()->constrained('fiscal_years')->nullOnDelete();
            $t->date('deposit_date');
            $t->string('payment_mode', 30);
            $t->foreignId('bank_account_id')->constrained('bank_accounts');
            $t->decimal('amount', 15, 2);
            $t->text('remarks')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deposit_collections');
    }
};
