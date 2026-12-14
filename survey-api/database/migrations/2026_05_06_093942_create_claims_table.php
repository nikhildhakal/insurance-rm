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
        Schema::create('claims', function (Blueprint $table) {
            $table->id();

            // Relationships
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('claim_type_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('assigned_surveyor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users');

            // Claim details (from your original table)
            $table->string('insurer')->nullable();          // Insurance company name
            $table->string('ac')->nullable();
            $table->string('sub_type')->nullable();
            $table->string('damage')->nullable();
            $table->enum('submitted', ['no', 'pending', 'submitted', 'approved', 'rejected'])->default('no');
            $table->boolean('stamp')->default(false);
            $table->decimal('estimated_loss', 15, 2)->nullable();
            $table->text('loss_reason')->nullable();
            $table->text('remarks')->nullable();
            $table->string('other_loss_reason')->nullable();

            // Deputation
            $table->date('deputation_date')->nullable();
            $table->time('deputation_time')->nullable();

            // Documents
            $table->string('policy_pdf')->nullable();
            $table->string('signed_dv_client')->nullable();

            $table->timestamps();

            // Indexes for performance
            $table->index(['client_id', 'created_at']);
            $table->index('assigned_surveyor_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('claims');
    }
};
