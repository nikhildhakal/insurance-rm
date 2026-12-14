<?php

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
        Schema::create('deputation_quotations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->onDelete('cascade');
            $table->date('deputation_date')->nullable();
            $table->date('document_received_date')->nullable();
            $table->date('report_submission_date')->nullable();
            $table->decimal('total_quotation_amount', 15, 2)->default(0);
            $table->text('reason_of_delay')->nullable();
            $table->text('remarks')->nullable();
            
            // Store quotations and invoices as JSON arrays
            $table->json('quotations')->nullable();
            $table->json('invoices')->nullable();
            
            $table->timestamps();
            
            // Add index for faster queries
            $table->index('client_id');
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('deputation_quotations');
    }
};
