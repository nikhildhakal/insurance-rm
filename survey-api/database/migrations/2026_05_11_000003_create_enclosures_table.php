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
        Schema::create('enclosures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients')->onDelete('cascade');

            // Radio button fields (yes/no)
            $table->string('final_survey_report', 255)->nullable();
            $table->string('concerned_submitted_documents', 255)->nullable();
            $table->string('photographs', 255)->nullable();
            $table->string('professional_fee_expenses_bill', 255)->nullable();
            $table->string('performance_service_fee_bill', 255)->nullable();
            $table->string('police_report', 255)->nullable();
            $table->string('estimates_of_repair_od', 255)->nullable();
            $table->string('final_bill_of_repair_od', 255)->nullable();
            $table->string('copy_of_bill_book_od', 255)->nullable();
            $table->string('copy_of_license_od', 255)->nullable();
            $table->string('claim_form', 255)->nullable();
            $table->string('drivers_letter', 255)->nullable();

            // Other fields
            $table->integer('number_of_pictures')->nullable();
            $table->text('remarks')->nullable();

            // Video fields - stored in uploaded_documents table, referenced here
            $table->unsignedBigInteger('incident_video')->nullable();
            $table->string('incident_video_original_name')->nullable();
            $table->string('incident_video_file_type')->nullable();
            $table->unsignedBigInteger('incident_video_file_size')->nullable();
            $table->timestamp('incident_video_uploaded_at')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('enclosures');
    }
};
