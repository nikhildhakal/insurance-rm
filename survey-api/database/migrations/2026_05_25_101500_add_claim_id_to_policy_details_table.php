<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('policy_details', function (Blueprint $table) {
            // Add claim_id after client_id
            $table->unsignedBigInteger('claim_id')->nullable()->after('client_id');
            $table->foreign('claim_id')->references('id')->on('claims')->onDelete('cascade');
        });

        // Backfill existing data
        DB::statement('
            UPDATE policy_details pd
            JOIN claims c ON c.client_id = pd.client_id
            SET pd.claim_id = c.id
            WHERE pd.claim_id IS NULL
        ');

        Schema::table('policy_details', function (Blueprint $table) {
            // Drop old foreign key and client_id
            $table->dropForeign(['client_id']);
            $table->dropColumn('client_id');
        });
    }

    public function down(): void
    {
        Schema::table('policy_details', function (Blueprint $table) {
            $table->unsignedBigInteger('client_id')->nullable()->after('id');
            $table->foreign('client_id')->references('id')->on('clients')->onDelete('cascade');
            $table->dropForeign(['claim_id']);
            $table->dropColumn('claim_id');
        });
    }
};
