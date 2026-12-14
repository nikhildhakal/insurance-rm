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
        Schema::create('claim_statuses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('claim_id')->constrained()->cascadeOnDelete();

            $table->boolean('claim_registration')->default(0);
            $table->dateTime('claim_registration_at')->nullable();

            $table->boolean('survey_deputation')->default(0);
            $table->dateTime('survey_deputation_at')->nullable();

            $table->boolean('claim_process')->default(0);
            $table->dateTime('claim_process_at')->nullable();

            $table->boolean('claim_approval')->default(0);
            $table->dateTime('claim_approval_at')->nullable();

            $table->boolean('dv_sent_to_client')->default(0);
            $table->dateTime('dv_sent_to_client_at')->nullable();

            $table->boolean('dv_signed_from_client')->default(0);
            $table->dateTime('dv_signed_from_client_at')->nullable();

            $table->boolean('forward_to_account')->default(0);
            $table->dateTime('forward_to_account_at')->nullable();

            $table->boolean('claim_settlement')->default(0);
            $table->dateTime('claim_settlement_at')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('claim_statuses');
    }
};
