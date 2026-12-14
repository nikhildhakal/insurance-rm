<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('driver_licenses', function (Blueprint $table) {
            // Add claim_id after client_id
            $table->unsignedBigInteger('claim_id')->nullable()->after('client_id');
            $table->foreign('claim_id')->references('id')->on('claims')->onDelete('cascade');
        });

        // Backfill existing data
        DB::statement('
            UPDATE driver_licenses dl
            JOIN claims c ON c.client_id = dl.client_id
            SET dl.claim_id = c.id
            WHERE dl.claim_id IS NULL
        ');

        Schema::table('driver_licenses', function (Blueprint $table) {
            // Drop old foreign key first
            $table->dropForeign(['client_id']);
            
            // Drop index added by allow_multiple_tp_entries migration
            $table->dropIndex(['client_id']); // It might be named driver_licenses_client_id_index or just client_id index

            // Drop client_id
            $table->dropColumn('client_id');
        });
    }

    public function down(): void
    {
        Schema::table('driver_licenses', function (Blueprint $table) {
            $table->unsignedBigInteger('client_id')->nullable()->after('id');
            $table->foreign('client_id')->references('id')->on('clients')->onDelete('cascade');
            $table->index('client_id', 'driver_licenses_client_id_index');
            $table->dropForeign(['claim_id']);
            $table->dropColumn('claim_id');
        });
    }
};
