<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('deputation_quotations', function (Blueprint $table) {
            // Add claim_id after client_id
            $table->unsignedBigInteger('claim_id')->nullable()->after('client_id');
            $table->foreign('claim_id')->references('id')->on('claims')->onDelete('cascade');
        });

        // Backfill existing data
        DB::statement('
            UPDATE deputation_quotations dq
            JOIN claims c ON c.client_id = dq.client_id
            SET dq.claim_id = c.id
            WHERE dq.claim_id IS NULL
        ');

        Schema::table('deputation_quotations', function (Blueprint $table) {
            // Drop old foreign key and client_id
            $table->dropForeign(['client_id']);
            // Drop the explicit index on client_id (added in create migration)
            $table->dropIndex(['client_id']);
            $table->dropColumn('client_id');
        });
    }

    public function down(): void
    {
        Schema::table('deputation_quotations', function (Blueprint $table) {
            $table->unsignedBigInteger('client_id')->nullable()->after('id');
            $table->foreign('client_id')->references('id')->on('clients')->onDelete('cascade');
            $table->index('client_id');
            $table->dropForeign(['claim_id']);
            $table->dropColumn('claim_id');
        });
    }
};
