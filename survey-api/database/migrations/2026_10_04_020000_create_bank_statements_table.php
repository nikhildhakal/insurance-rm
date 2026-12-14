<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_statements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bank_account_id')->constrained('bank_accounts')->restrictOnDelete();
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('opening_balance', 18, 2);
            $table->decimal('closing_balance', 18, 2);
            $table->string('status', 20)->default('draft');
            $table->string('source_type', 20)->default('manual');
            $table->string('source_file_name')->nullable();
            $table->string('source_file_path', 2048)->nullable();
            $table->string('source_file_mime', 100)->nullable();
            $table->char('source_file_hash', 64)->nullable();
            $table->decimal('book_balance_at_close', 18, 2)->nullable();
            $table->decimal('outstanding_total_at_close', 18, 2)->nullable();
            $table->decimal('adjusted_statement_balance_at_close', 18, 2)->nullable();
            $table->decimal('difference_at_close', 18, 2)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reopened_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('reopened_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(
                ['bank_account_id', 'period_start', 'period_end'],
                'bank_statements_account_period_unique'
            );
            $table->unique(
                ['bank_account_id', 'source_file_hash'],
                'bank_statements_account_file_hash_unique'
            );
            $table->index(
                ['bank_account_id', 'status', 'period_end'],
                'bank_statements_account_status_period_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_statements');
    }
};
