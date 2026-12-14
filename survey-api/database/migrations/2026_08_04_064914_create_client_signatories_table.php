<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('client_signatories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('name')->nullable();
            $table->string('role')->nullable();
            $table->foreignId('gender_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $table->string('dob_bs')->nullable();
            $table->date('dob_ad')->nullable();
            $table->string('citizenship_no')->nullable();
            $table->string('citz_issue_date_bs')->nullable();
            $table->date('citz_issue_date_ad')->nullable();
            $table->foreignId('citz_issue_district_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $table->string('mobile_number')->nullable();
            $table->string('email')->nullable();
            $table->string('fathers_name')->nullable();
            $table->string('mothers_name')->nullable();
            $table->foreignId('occupation_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_signatories');
    }
};
