<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_reconciliation_match_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bank_statement_id')->constrained('bank_statements')->cascadeOnDelete();
            $table->string('match_method', 20)->default('manual');
            $table->string('status', 20)->default('active');
            $table->foreignId('matched_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('matched_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->text('void_reason')->nullable();
            $table->timestamps();

            $table->index(
                ['bank_statement_id', 'status'],
                'bank_match_groups_statement_status_index'
            );
        });

        Schema::create('bank_reconciliation_group_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('match_group_id')
                ->constrained('bank_reconciliation_match_groups', indexName: 'bank_group_lines_group_foreign')
                ->cascadeOnDelete();
            $table->foreignId('statement_line_id')
                ->constrained('bank_statement_lines', indexName: 'bank_group_lines_line_foreign')
                ->restrictOnDelete();
            $table->timestamps();

            $table->unique(
                ['match_group_id', 'statement_line_id'],
                'bank_group_lines_group_line_unique'
            );
            $table->index('statement_line_id', 'bank_group_lines_line_index');
        });

        Schema::create('bank_reconciliation_group_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('match_group_id')
                ->constrained('bank_reconciliation_match_groups', indexName: 'bank_group_transactions_group_foreign')
                ->cascadeOnDelete();
            $table->foreignId('transaction_id')
                ->constrained('transactions', indexName: 'bank_group_transactions_transaction_foreign')
                ->restrictOnDelete();
            $table->timestamps();

            $table->unique(
                ['match_group_id', 'transaction_id'],
                'bank_group_transactions_group_transaction_unique'
            );
            $table->index('transaction_id', 'bank_group_transactions_transaction_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_reconciliation_group_transactions');
        Schema::dropIfExists('bank_reconciliation_group_lines');
        Schema::dropIfExists('bank_reconciliation_match_groups');
    }
};
