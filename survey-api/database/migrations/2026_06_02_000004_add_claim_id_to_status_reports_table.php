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
        if (!Schema::hasColumn('status_reports', 'claim_id')) {
            Schema::table('status_reports', function (Blueprint $table) {
                $table->unsignedBigInteger('claim_id')->nullable()->after('id');
                $table->foreign('claim_id')->references('id')->on('claims')->nullOnDelete();
            });

            // Backfill claim_id from claims using client_id
            DB::statement('UPDATE status_reports sr JOIN claims c ON c.client_id = sr.client_id SET sr.claim_id = c.id WHERE sr.claim_id IS NULL');
        }

        // Remove client_id column if it still exists
        if (Schema::hasColumn('status_reports', 'client_id')) {
            Schema::table('status_reports', function (Blueprint $table) {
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
        if (!Schema::hasColumn('status_reports', 'client_id')) {
            Schema::table('status_reports', function (Blueprint $table) {
                $table->unsignedBigInteger('client_id')->nullable()->after('id');
                $table->foreign('client_id')->references('id')->on('clients')->onDelete('cascade');
            });
        }

        if (Schema::hasColumn('status_reports', 'claim_id')) {
            Schema::table('status_reports', function (Blueprint $table) {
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
