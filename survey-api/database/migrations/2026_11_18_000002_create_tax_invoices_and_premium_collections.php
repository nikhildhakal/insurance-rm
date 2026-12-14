<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tax_invoices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('policy_id')->unique()->constrained('policies')->cascadeOnDelete();
            $t->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $t->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $t->foreignId('fiscal_year_id')->nullable()->constrained('fiscal_years')->nullOnDelete();
            $t->string('invoice_no')->unique();
            $t->string('document_no')->nullable()->index();
            $t->string('policy_no')->nullable()->index();
            $t->decimal('total_amount', 15, 2)->default(0);
            $t->timestamps();
        });

        Schema::create('premium_collections', function (Blueprint $t) {
            $t->id();
            $t->string('receipt_no')->unique();
            $t->foreignId('tax_invoice_id')->constrained('tax_invoices')->cascadeOnDelete();
            $t->foreignId('policy_id')->constrained('policies')->cascadeOnDelete();
            $t->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $t->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $t->foreignId('fiscal_year_id')->nullable()->constrained('fiscal_years')->nullOnDelete();
            $t->date('collection_date');
            $t->string('first_name')->nullable();
            $t->string('middle_name')->nullable();
            $t->string('last_name')->nullable();
            $t->string('gender', 20)->nullable();
            $t->string('contact')->nullable();
            $t->string('address')->nullable();
            $t->string('citizenship_no')->nullable();
            $t->string('occupation')->nullable();
            $t->string('father_name')->nullable();
            $t->decimal('cash', 15, 2)->nullable();
            $t->string('payment_mode', 30);
            $t->decimal('amount', 15, 2);
            $t->foreignId('bank_account_id')->nullable()->constrained('bank_accounts')->nullOnDelete();
            $t->string('cheque_number')->nullable();
            $t->date('cheque_date')->nullable();
            $t->string('bank')->nullable();
            $t->string('bank_account_number')->nullable();
            $t->string('bank_account_name')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('premium_collections');
        Schema::dropIfExists('tax_invoices');
    }
};
