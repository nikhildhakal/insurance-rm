<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Employee profile details: social profile ids, emergency contacts,
 * qualifications and work experience, plus their lookups.
 *
 * No company_id (survey runs a single company). Records are removed with the
 * employee. A lookup that is in use cannot be deleted, so history is never
 * orphaned. Countries come from survey's existing `countries` table.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->string('skype_id', 64)->nullable();
            $table->string('facebook_id', 64)->nullable();
            $table->string('twitter_id', 64)->nullable();
            $table->string('linkedin_id', 64)->nullable();
            $table->string('whatsapp_id', 64)->nullable();
        });

        Schema::create('relation_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->timestamps();
        });

        Schema::create('qualification_education_levels', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->timestamps();
        });

        Schema::create('qualification_languages', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->timestamps();
        });

        Schema::create('qualification_skills', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->timestamps();
        });

        Schema::create('employee_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('relation_type_id')->nullable()->constrained('relation_types')->restrictOnDelete();
            $table->boolean('is_primary')->default(false);
            $table->boolean('is_dependent')->default(false);
            $table->string('contact_name', 191);
            $table->string('work_phone', 30)->nullable();
            $table->string('work_phone_ext', 10)->nullable();
            $table->string('personal_phone', 30)->nullable();
            $table->string('home_phone', 30)->nullable();
            $table->string('work_email', 191)->nullable();
            $table->string('personal_email', 191)->nullable();
            $table->string('address1', 191)->nullable();
            $table->string('address2', 191)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('state', 100)->nullable();
            $table->string('zip', 20)->nullable();
            $table->foreignId('country_id')->nullable()->constrained('countries')->nullOnDelete();
            $table->timestamps();

            $table->index(['employee_id', 'is_primary']);
        });

        Schema::create('employee_qualifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('education_level_id')->nullable()->constrained('qualification_education_levels')->restrictOnDelete();
            $table->string('institution_name', 191);
            $table->date('from_date')->nullable();
            $table->date('to_date')->nullable();
            $table->foreignId('language_id')->nullable()->constrained('qualification_languages')->restrictOnDelete();
            $table->foreignId('skill_id')->nullable()->constrained('qualification_skills')->restrictOnDelete();
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index('employee_id');
        });

        Schema::create('employee_work_experiences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('company_name', 191);
            $table->string('post', 191);
            $table->date('from_date')->nullable();
            $table->date('to_date')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['employee_id', 'from_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_work_experiences');
        Schema::dropIfExists('employee_qualifications');
        Schema::dropIfExists('employee_contacts');
        Schema::dropIfExists('qualification_skills');
        Schema::dropIfExists('qualification_languages');
        Schema::dropIfExists('qualification_education_levels');
        Schema::dropIfExists('relation_types');

        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn(['skype_id', 'facebook_id', 'twitter_id', 'linkedin_id', 'whatsapp_id']);
        });
    }
};
