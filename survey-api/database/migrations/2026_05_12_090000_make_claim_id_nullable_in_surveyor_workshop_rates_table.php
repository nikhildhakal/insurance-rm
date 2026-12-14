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
        Schema::table('surveyor_workshop_rates', function (Blueprint $table) {
            $table->dropForeign(['claim_id']);
            $table->dropIndex(['claim_id', 'surveyor_id']);
            $table->dropIndex(['claim_id', 'workshop_id']);
            
            $table->foreignId('claim_id')->nullable()->change();
            
            $table->foreign('claim_id')->references('id')->on('claims')->onDelete('cascade');
            $table->index(['claim_id', 'surveyor_id']);
            $table->index(['claim_id', 'workshop_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('surveyor_workshop_rates', function (Blueprint $table) {
            $table->dropForeign(['claim_id']);
            $table->dropIndex(['claim_id', 'surveyor_id']);
            $table->dropIndex(['claim_id', 'workshop_id']);
            
            $table->foreignId('claim_id')->nullable(false)->change();
            
            $table->foreign('claim_id')->references('id')->on('claims')->onDelete('cascade');
            $table->index(['claim_id', 'surveyor_id']);
            $table->index(['claim_id', 'workshop_id']);
        });
    }
};
