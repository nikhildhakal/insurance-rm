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
        Schema::create('surveyor_workshop_rates', function (Blueprint $table) {
            $table->id();
            $table->string('claim_no')->nullable();
            $table->string('client_name')->nullable();
            $table->string('workshop_name')->nullable();
            $table->text('workshop_remarks')->nullable();
            $table->integer('workshop_fairness')->nullable();
            $table->string('surveyor_name')->nullable();
            $table->text('surveyor_remarks')->nullable();
            $table->integer('surveyor_rating')->nullable();
            $table->foreignId('claim_id')->constrained()->onDelete('cascade');
            $table->foreignId('surveyor_id')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('workshop_id')->nullable()->constrained()->onDelete('set null');
            $table->timestamps();
            
            $table->index(['claim_id', 'surveyor_id']);
            $table->index(['claim_id', 'workshop_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('surveyor_workshop_rates');
    }
};
