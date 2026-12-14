<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->string('type_of_branch')->nullable();
            $table->string('under_regional_office')->nullable();
            $table->string('branch_name_english')->nullable();
            $table->string('branch_name_nepali')->nullable();
            $table->string('branch_code')->nullable();
            $table->string('external_branch_code')->nullable();
            $table->string('branch_address')->nullable();
            $table->string('province')->nullable();
            $table->string('district')->nullable();
            $table->string('local_level')->nullable();
            $table->string('ward_no')->nullable();
            $table->string('tole')->nullable();
            $table->string('phone_no', 50)->nullable();
            $table->string('email')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branches');
    }
};
