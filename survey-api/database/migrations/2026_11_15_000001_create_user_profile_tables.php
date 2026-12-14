<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('user_profiles')) {
            Schema::create('user_profiles', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
                $table->string('nepali_name')->nullable();
                $table->string('honour', 50)->nullable();
                $table->string('code')->nullable();
                $table->string('phone')->nullable();
                $table->string('passport_citizenship')->nullable();
                $table->string('company_name')->nullable();
                $table->string('branch_code')->nullable();
                $table->string('location')->nullable();
                $table->string('address')->nullable();
                $table->string('designation')->nullable();
                $table->string('contact_person')->nullable();
                $table->string('logo')->nullable();
                $table->string('license_no')->nullable();
                $table->string('agent_registration_no')->nullable();
                $table->string('agent_marketing_code')->nullable();
                $table->string('vat_pan_no')->nullable();
                $table->string('digital_stamp')->nullable();
                $table->string('digital_signature')->nullable();
                $table->json('agency_profile')->nullable();
                $table->json('technician_profile')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('surveyor_profiles')) {
            Schema::create('surveyor_profiles', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
                $table->string('expertise')->nullable();
                $table->string('class')->nullable();
                $table->string('surveyor_type')->nullable();
                $table->string('registration_type')->nullable();
                $table->string('surveyor_station')->nullable();
                $table->foreignId('district_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('municipality_id')->nullable()->constrained()->nullOnDelete();
                $table->string('ward_no', 100)->nullable();
                $table->string('street')->nullable();
                $table->string('education_degree')->nullable();
                $table->timestamps();
            });
        }

        DB::statement(<<<'SQL'
            INSERT INTO user_profiles (
                user_id, nepali_name, honour, code, phone, passport_citizenship,
                company_name, branch_code, location, address, designation,
                contact_person, logo, license_no, agent_registration_no,
                agent_marketing_code, vat_pan_no, digital_stamp, digital_signature,
                agency_profile, technician_profile, created_at, updated_at
            )
            SELECT
                id, nepali_name, honour, code, phone, passport_citizenship,
                company_name, branch_code, location, address, designation,
                contact_person, logo, license_no, agent_registration_no,
                agent_marketing_code, vat_pan_no, digital_stamp, digital_signature,
                agency_profile, technician_profile, COALESCE(created_at, CURRENT_TIMESTAMP),
                COALESCE(updated_at, CURRENT_TIMESTAMP)
            FROM users AS u
            WHERE NOT EXISTS (SELECT 1 FROM user_profiles AS p WHERE p.user_id = u.id)
        SQL);

        DB::statement(<<<'SQL'
            INSERT INTO surveyor_profiles (
                user_id, expertise, class, surveyor_type, registration_type,
                surveyor_station, district_id, municipality_id, ward_no, street,
                education_degree, created_at, updated_at
            )
            SELECT
                id, expertise, class, surveyor_type, registration_type,
                surveyor_station, district_id, municipality_id, ward_no, street,
                education_degree, COALESCE(created_at, CURRENT_TIMESTAMP),
                COALESCE(updated_at, CURRENT_TIMESTAMP)
            FROM users AS u
            WHERE NOT EXISTS (SELECT 1 FROM surveyor_profiles AS p WHERE p.user_id = u.id)
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('surveyor_profiles');
        Schema::dropIfExists('user_profiles');
    }
};
