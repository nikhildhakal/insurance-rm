<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Policy vouchers (premium, receipt, refund) have no vendor.
        Schema::table('transaction_entries', function (Blueprint $table) {
            $table->dropForeign(['vendor_id']);
        });

        Schema::table('transaction_entries', function (Blueprint $table) {
            $table->unsignedBigInteger('vendor_id')->nullable()->change();
            $table->foreign('vendor_id')->references('id')->on('vendors');

            $table->foreignId('policy_id')->nullable()->after('vendor_id')
                ->constrained('policies')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('transaction_entries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('policy_id');
            $table->dropForeign(['vendor_id']);
        });

        Schema::table('transaction_entries', function (Blueprint $table) {
            $table->unsignedBigInteger('vendor_id')->nullable(false)->change();
            $table->foreign('vendor_id')->references('id')->on('vendors');
        });
    }
};
