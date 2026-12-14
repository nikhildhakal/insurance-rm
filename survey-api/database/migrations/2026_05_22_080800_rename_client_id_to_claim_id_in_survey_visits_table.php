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
        Schema::table('survey_visits', function (Blueprint $table) {
            $table->dropForeign(['client_id']);           // drop old FK constraint
            $table->renameColumn('client_id', 'claim_id');
            $table->foreign('claim_id')                  // add new FK constraint
                ->references('id')
                ->on('claims')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('survey_visits', function (Blueprint $table) {
            $table->dropForeign(['claim_id']);
            $table->renameColumn('claim_id', 'client_id');
            $table->foreign('client_id')
                ->references('id')
                ->on('clients')
                ->onDelete('cascade');
        });
    }
};
