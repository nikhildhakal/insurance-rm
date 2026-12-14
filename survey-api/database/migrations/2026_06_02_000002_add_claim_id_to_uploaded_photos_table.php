<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Add claim_id if it doesn't already exist
        if (!Schema::hasColumn('uploaded_photos', 'claim_id')) {
            Schema::table('uploaded_photos', function (Blueprint $table) {
                $table->unsignedBigInteger('claim_id')->nullable()->after('id');
                $table->foreign('claim_id')->references('id')->on('claims')->nullOnDelete();
            });

            // Backfill claim_id from claims using client_id
            DB::statement('UPDATE uploaded_photos up JOIN claims c ON c.client_id = up.client_id SET up.claim_id = c.id WHERE up.claim_id IS NULL');
        }

        // Remove client_id column if it still exists
        if (Schema::hasColumn('uploaded_photos', 'client_id')) {
            Schema::table('uploaded_photos', function (Blueprint $table) {
                try {
                    $table->dropForeign(['client_id']);
                } catch (\Exception $e) {
                }
                try {
                    $table->dropColumn('client_id');
                } catch (\Exception $e) {
                }
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasColumn('uploaded_photos', 'client_id')) {
            Schema::table('uploaded_photos', function (Blueprint $table) {
                $table->unsignedBigInteger('client_id')->nullable()->after('id');
                $table->foreign('client_id')->references('id')->on('clients')->onDelete('cascade');
            });
        }

        if (Schema::hasColumn('uploaded_photos', 'claim_id')) {
            Schema::table('uploaded_photos', function (Blueprint $table) {
                try {
                    $table->dropForeign(['claim_id']);
                } catch (\Exception $e) {
                }
                try {
                    $table->dropColumn('claim_id');
                } catch (\Exception $e) {
                }
            });
        }
    }
};
