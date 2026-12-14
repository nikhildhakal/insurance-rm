<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('premium_collection_misc_adjustments');
        Schema::dropIfExists('premium_collection_payments');

        Schema::create('premium_collection_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('premium_collection_id')->constrained('premium_collections', 'id', 'pcp_pc_fk')->cascadeOnDelete();
            $table->string('method', 100);
            $table->decimal('amount', 15, 2);
            $table->string('cheque_number')->nullable();
            $table->date('cheque_date')->nullable();
            $table->timestamps();
        });

        Schema::create('premium_collection_misc_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('policy_id')->constrained('policies', 'id', 'pcma_policy_fk')->cascadeOnDelete();
            $table->foreignId('premium_collection_id')->constrained('premium_collections', 'id', 'pcma_pc_fk')->cascadeOnDelete();
            $table->decimal('amount', 8, 2); // signed: premium - received (max +-5)
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('premium_collection_misc_adjustments');
        Schema::dropIfExists('premium_collection_payments');
    }
};
