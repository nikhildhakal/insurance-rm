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
        Schema::create('policy_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->onDelete('cascade');
            $table->string('policy_no')->nullable();
            $table->string('claim_no')->nullable();
            $table->string('vehicle_number')->nullable();
            $table->string('policy_excess_mandatory_val')->nullable();
            $table->string('policy_excess_optional')->nullable();
            $table->text('risk_covered')->nullable();
            $table->date('period_cover_start')->nullable();
            $table->date('period_cover_end')->nullable();
            $table->string('sum_insured')->nullable();
            $table->string('type_of_policy')->nullable();
            $table->date('date_of_incident')->nullable();
            $table->text('remarks')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('policy_details');
    }
};
