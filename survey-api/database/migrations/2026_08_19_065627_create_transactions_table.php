<?php

use App\Models\Account\ChartOfAccount;
use App\Models\Account\TransactionEntry;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(TransactionEntry::class)->constrained();
            $table->foreignIdFor(ChartOfAccount::class)->constrained();
            $table->string('general_ledger', 255)->nullable();
            $table->float('debit_amount')->nullable();
            $table->float('credit_amount')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
