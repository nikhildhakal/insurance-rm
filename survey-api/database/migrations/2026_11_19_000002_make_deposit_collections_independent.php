<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('deposit_collections', function (Blueprint $t) {
            $t->dropForeign(['premium_collection_id']);
            $t->dropForeign(['tax_invoice_id']);
            $t->dropForeign(['policy_id']);
            $t->dropUnique(['premium_collection_id']);
        });
        Schema::table('deposit_collections', function (Blueprint $t) {
            $t->unsignedBigInteger('premium_collection_id')->nullable()->change();
            $t->unsignedBigInteger('tax_invoice_id')->nullable()->change();
            $t->unsignedBigInteger('policy_id')->nullable()->change();
            $t->decimal('used_amount', 15, 2)->default(0)->after('amount');
            $t->decimal('refunded_amount', 15, 2)->default(0)->after('used_amount');
        });
        Schema::table('premium_collections', function (Blueprint $t) {
            $t->unsignedBigInteger('deposit_collection_id')->nullable()->after('bank_account_id');
        });
        Schema::create('deposit_adjustments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('deposit_collection_id')->constrained('deposit_collections');
            $t->foreignId('premium_collection_id')->constrained('premium_collections');
            $t->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $t->decimal('amount', 15, 2);
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deposit_adjustments');
        Schema::table('premium_collections', fn (Blueprint $t) => $t->dropColumn('deposit_collection_id'));
        Schema::table('deposit_collections', fn (Blueprint $t) => $t->dropColumn(['used_amount', 'refunded_amount']));
    }
};
