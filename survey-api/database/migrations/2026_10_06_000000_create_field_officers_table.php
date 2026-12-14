<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('field_officers', function (Blueprint $table) {
            $table->id();
            $table->string('name_english');
            $table->string('name_nepali')->nullable();
            $table->string('designation')->nullable();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->text('full_address')->nullable();
            $table->unsignedTinyInteger('province')->nullable();
            $table->unsignedBigInteger('district')->nullable();
            $table->unsignedBigInteger('local_level')->nullable();
            $table->unsignedInteger('ward_number')->nullable();
            $table->string('tole')->nullable();
            $table->string('appointed_date_bs')->nullable();
            $table->string('gender')->nullable();
            $table->string('contact_no', 50)->nullable();
            $table->string('email')->nullable();
            $table->string('marketing_code')->nullable()->unique();
            $table->string('status')->default('Active');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('field_officers');
    }
};
