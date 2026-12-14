<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** IRD sync state for tax invoices and credit notes (credit notes are policy_documents rows). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tax_invoices', function (Blueprint $table) {
            $this->addIrdColumns($table);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
        });
        Schema::table('policy_documents', fn (Blueprint $table) => $this->addIrdColumns($table));
    }

    public function down(): void
    {
        Schema::table('tax_invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
            $table->dropColumn(['is_synced_with_ird', 'is_realtime', 'ird_synced_at', 'ird_transaction_id']);
        });
        Schema::table('policy_documents', function (Blueprint $table) {
            $table->dropColumn(['is_synced_with_ird', 'is_realtime', 'ird_synced_at', 'ird_transaction_id']);
        });
    }

    private function addIrdColumns(Blueprint $table): void
    {
        $table->boolean('is_synced_with_ird')->default(false);
        $table->boolean('is_realtime')->default(false);
        $table->timestamp('ird_synced_at')->nullable();
        $table->string('ird_transaction_id')->nullable();
    }
};
