<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_reconciliation_outstandings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bank_statement_id')->constrained('bank_statements')->cascadeOnDelete();
            $table->foreignId('transaction_id')->constrained('transactions')->restrictOnDelete();
            $table->decimal('signed_amount', 18, 2);
            $table->timestamps();

            $table->unique(
                ['bank_statement_id', 'transaction_id'],
                'bank_outstandings_statement_transaction_unique'
            );
        });

        Schema::create('bank_reconciliation_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bank_account_id')->constrained('bank_accounts')->cascadeOnDelete();
            $table->foreignId('bank_statement_id')->nullable()->constrained('bank_statements')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event_type', 40);
            $table->json('payload')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(
                ['bank_account_id', 'created_at'],
                'bank_reconciliation_events_account_date_index'
            );
            $table->index(
                ['bank_statement_id', 'event_type'],
                'bank_reconciliation_events_statement_type_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_reconciliation_events');
        Schema::dropIfExists('bank_reconciliation_outstandings');
    }
};
