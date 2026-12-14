<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deputation_quotation_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deputation_quotation_id')->constrained()->onDelete('cascade');
            $table->enum('entry_type', ['quotation', 'invoice']);
            $table->enum('claim_type', ['od', 'tp']);
            $table->foreignId('workshop_id')->constrained('workshops')->cascadeOnDelete();
            $table->decimal('amount', 15, 2)->default(0);
            $table->timestamps();

            $table->index(['deputation_quotation_id', 'entry_type'], 'dq_entries_dq_id_entry_type_idx');
            $table->index(['deputation_quotation_id', 'claim_type'], 'dq_entries_dq_id_claim_type_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deputation_quotation_entries');
    }
};
