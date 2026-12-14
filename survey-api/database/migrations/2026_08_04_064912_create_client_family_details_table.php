<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('client_family_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('fathers_name')->nullable();
            $table->string('fathers_citizenship_no')->nullable();
            $table->foreignId('father_citz_district_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $table->string('grandfathers_name')->nullable();
            $table->string('grandfathers_citizenship_no')->nullable();
            $table->foreignId('grandfather_citz_district_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $table->string('mothers_name')->nullable();
            $table->string('spouse_name')->nullable();
            $table->string('spouse_citizen_no')->nullable();
            $table->foreignId('spouse_citz_district_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_family_details');
    }
};
