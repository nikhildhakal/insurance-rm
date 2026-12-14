<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bank_id')->constrained('banks')->restrictOnDelete();
            $table->foreignId('chart_of_account_id')->unique()->constrained('chart_of_accounts')->restrictOnDelete();
            $table->string('nickname');
            $table->string('account_number');
            $table->char('currency', 3)->default('NPR');
            $table->date('reconciliation_start_date');
            $table->decimal('opening_balance', 18, 2);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['bank_id', 'account_number'], 'bank_accounts_bank_number_unique');
            $table->index(['is_active', 'bank_id'], 'bank_accounts_active_bank_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_accounts');
    }
};
