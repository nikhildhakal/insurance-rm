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
        Schema::create('comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('claim_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            
            // Columns for each report heading section
            $table->text('subject')->nullable();
            $table->text('policy_details')->nullable();
            $table->text('assessment_summary')->nullable();
            $table->text('enclosures')->nullable();
            $table->text('executive_summary')->nullable();
            $table->text('motor_survey')->nullable();
            $table->text('vehicle_particulars')->nullable();
            $table->text('driver_license')->nullable();
            $table->text('survey')->nullable();
            $table->text('incident_details')->nullable();
            $table->text('survey_description_od')->nullable();
            $table->text('survey_description_tp')->nullable();
            $table->text('survey_description')->nullable();
            $table->text('documents_received')->nullable();
            $table->text('quotation_received')->nullable();
            $table->text('invoice_received')->nullable();
            $table->text('observation')->nullable();
            $table->text('conclusion')->nullable();
            $table->text('professional_fee')->nullable();
            $table->text('annexes')->nullable();
            $table->text('loss_assessment')->nullable();
            
            $table->timestamps();
            
            // Unique constraint to ensure one comment row per user per claim
            $table->unique(['claim_id', 'user_id']);
            
            // Index for faster queries
            $table->index('claim_id');
            $table->index('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('comments');
    }
};
