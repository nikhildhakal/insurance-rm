<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('client_kyc_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('kyc_no')->unique();
            $table->foreignId('customer_type_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $table->foreignId('honour_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $table->string('name_en')->nullable();
            $table->string('name_np')->nullable();
            $table->foreignId('id_type_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $table->string('citizenship_no')->nullable();
            $table->string('passport_no')->nullable();
            $table->string('national_id_no')->nullable();
            $table->string('id_issue_date_bs')->nullable();
            $table->date('id_issue_date_ad')->nullable();
            $table->foreignId('id_issue_district_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $table->string('pan_vat_no')->nullable();
            $table->string('pan_vat_registration_date_bs')->nullable();
            $table->date('pan_vat_registration_date_ad')->nullable();
            $table->foreignId('gender_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $table->foreignId('province_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $table->foreignId('district_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $table->foreignId('local_level_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $table->string('ward_no')->nullable();
            $table->string('tole')->nullable();
            $table->string('dob_bs')->nullable();
            $table->date('dob_ad')->nullable();
            $table->string('phone_no')->nullable();
            $table->string('mobile_number')->nullable();
            $table->string('email_id')->nullable();
            $table->foreignId('occupation_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $table->foreignId('payment_source_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $table->string('payment_source_other')->nullable();
            $table->boolean('is_politically_exposed_person')->default(false);
            $table->foreignId('party_inspection_category_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_kyc_details');
    }
};
