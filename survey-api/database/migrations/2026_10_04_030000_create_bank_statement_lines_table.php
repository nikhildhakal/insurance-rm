<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_statement_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bank_statement_id')->constrained('bank_statements')->cascadeOnDelete();
            $table->date('transaction_date');
            $table->string('reference')->nullable();
            $table->text('description');
            $table->decimal('amount', 18, 2);
            $table->decimal('running_balance', 18, 2)->nullable();
            $table->string('source_type', 20)->default('manual');
            $table->unsignedInteger('source_row_number')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('excluded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('excluded_at')->nullable();
            $table->text('exclusion_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(
                ['bank_statement_id', 'source_row_number'],
                'bank_statement_lines_statement_row_unique'
            );
            $table->index(
                ['bank_statement_id', 'transaction_date'],
                'bank_statement_lines_statement_date_index'
            );
            $table->index('reference');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_statement_lines');
    }
};
