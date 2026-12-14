<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * client_id: the client a system voucher is for (policy and deposit vouchers have no vendor).
 * source_type / source_id: the record a system voucher was posted from (e.g. a deposit),
 * so it is posted once and can't be edited by hand.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaction_entries', function (Blueprint $table) {
            $table->foreignId('client_id')->nullable()->after('policy_id')
                ->constrained('clients')->restrictOnDelete();
            $table->string('source_type', 40)->nullable()->after('client_id');
            $table->unsignedBigInteger('source_id')->nullable()->after('source_type');
            $table->index(['source_type', 'source_id'], 'transaction_entries_source_index');
        });

        DB::table('transaction_entries as te')
            ->join('policies as p', 'p.id', '=', 'te.policy_id')
            ->whereNull('te.client_id')
            ->update(['te.client_id' => DB::raw('p.client_id')]);
    }

    public function down(): void
    {
        Schema::table('transaction_entries', function (Blueprint $table) {
            $table->dropIndex('transaction_entries_source_index');
            $table->dropColumn(['source_type', 'source_id']);
            $table->dropConstrainedForeignId('client_id');
        });
    }
};
