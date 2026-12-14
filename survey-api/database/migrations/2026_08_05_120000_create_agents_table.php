<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agents', function (Blueprint $table) {
            $table->id();
            $table->string('honour')->nullable();
            $table->string('name');
            $table->unsignedTinyInteger('province_id')->nullable();
            $table->foreignId('district_id')->nullable()->constrained('districts')->nullOnDelete();
            $table->foreignId('local_level_id')->nullable()->constrained('municipalities')->nullOnDelete();
            $table->string('ward_no')->nullable();
            $table->string('tole')->nullable();
            $table->string('date_of_birth')->nullable();
            $table->string('citizenship_no')->nullable();
            $table->foreignId('citizenship_issue_district_id')->nullable()->constrained('districts')->nullOnDelete();
            $table->string('citizenship_issue_date')->nullable();
            $table->string('pan_no')->nullable();
            $table->string('mobile_no', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('gender')->nullable();
            $table->string('agent_licence_no')->nullable();
            $table->string('licence_issue_date')->nullable();
            $table->string('licence_expiry_date')->nullable();
            $table->string('father_name')->nullable();
            $table->string('father_citizenship_no')->nullable();
            $table->foreignId('father_citizenship_issue_district_id')->nullable()->constrained('districts')->nullOnDelete();
            $table->unsignedTinyInteger('father_province_id')->nullable();
            $table->foreignId('father_district_id')->nullable()->constrained('districts')->nullOnDelete();
            $table->foreignId('father_local_level_id')->nullable()->constrained('municipalities')->nullOnDelete();
            $table->string('father_ward_no')->nullable();
            $table->string('father_tole')->nullable();
            $table->string('grandfather_name')->nullable();
            $table->string('grandfather_citizenship_no')->nullable();
            $table->foreignId('grandfather_citizenship_issue_district_id')->nullable()->constrained('districts')->nullOnDelete();
            $table->unsignedTinyInteger('grandfather_province_id')->nullable();
            $table->foreignId('grandfather_district_id')->nullable()->constrained('districts')->nullOnDelete();
            $table->foreignId('grandfather_local_level_id')->nullable()->constrained('municipalities')->nullOnDelete();
            $table->string('grandfather_ward_no')->nullable();
            $table->string('grandfather_tole')->nullable();
            $table->string('mother_name')->nullable();
            $table->string('spouse_name')->nullable();
            $table->string('spouse_citizenship_no')->nullable();
            $table->foreignId('spouse_citizenship_issue_district_id')->nullable()->constrained('districts')->nullOnDelete();
            $table->unsignedTinyInteger('spouse_province_id')->nullable();
            $table->foreignId('spouse_district_id')->nullable()->constrained('districts')->nullOnDelete();
            $table->foreignId('spouse_local_level_id')->nullable()->constrained('municipalities')->nullOnDelete();
            $table->string('spouse_ward_no')->nullable();
            $table->string('spouse_tole')->nullable();
            $table->string('citizenship_document')->nullable();
            $table->string('photo')->nullable();
            $table->string('agent_licence_document')->nullable();
            $table->string('pan_document')->nullable();
            $table->string('certificate_document')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agents');
    }
};
