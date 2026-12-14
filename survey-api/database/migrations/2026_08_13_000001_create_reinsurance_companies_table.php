<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reinsurance_companies', function (Blueprint $table) {
            $table->id();
            $table->string('company_type')->nullable();
            $table->string('company_origin')->nullable();
            $table->string('company_name')->nullable();
            $table->unsignedTinyInteger('province_id')->nullable();
            $table->foreignId('district_id')->nullable()->constrained('districts')->nullOnDelete();
            $table->foreignId('local_level_id')->nullable()->constrained('municipalities')->nullOnDelete();
            $table->string('ward_no')->nullable();
            $table->string('tole')->nullable();
            $table->string('vat_pan_registration_number')->nullable();
            $table->string('phone_number')->nullable();
            $table->string('email')->nullable();
            $table->decimal('rating', 8, 2)->nullable();
            $table->string('account_code')->nullable();
            $table->text('bank_account_details')->nullable();
            $table->string('foreign_country')->nullable();
            $table->string('foreign_city')->nullable();
            $table->text('foreign_full_address')->nullable();
            $table->string('foreign_registration_number')->nullable();
            $table->string('foreign_phone_number')->nullable();
            $table->string('foreign_email')->nullable();
            $table->string('foreign_account_code')->nullable();
            $table->text('foreign_bank_account_details')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reinsurance_companies');
    }
};
