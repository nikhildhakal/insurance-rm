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
        if (!Schema::hasColumn('uploaded_documents', 'claim_id')) {
            Schema::table('uploaded_documents', function (Blueprint $table) {
                $table->unsignedBigInteger('claim_id')->nullable()->after('client_id');
                $table->foreign('claim_id')->references('id')->on('claims')->nullOnDelete();
            });

            // Backfill claim_id from claims using client_id
            DB::statement('UPDATE uploaded_documents ud JOIN claims c ON c.client_id = ud.client_id SET ud.claim_id = c.id WHERE ud.claim_id IS NULL');
        }

        // Remove client_id column if it still exists
        if (Schema::hasColumn('uploaded_documents', 'client_id')) {
            Schema::table('uploaded_documents', function (Blueprint $table) {
                try {
                    $table->dropForeign(['client_id']);
                } catch (\Exception $e) {
                    // ignore if foreign key does not exist
                }
                try {
                    $table->dropColumn('client_id');
                } catch (\Exception $e) {
                    // ignore if column cannot be dropped
                }
            });
        }
    }

    public function down(): void
    {
        // Recreate client_id if missing and drop claim_id
        if (!Schema::hasColumn('uploaded_documents', 'client_id')) {
            Schema::table('uploaded_documents', function (Blueprint $table) {
                $table->unsignedBigInteger('client_id')->nullable()->after('id');
                $table->foreign('client_id')->references('id')->on('clients')->onDelete('cascade');
            });
        }

        if (Schema::hasColumn('uploaded_documents', 'claim_id')) {
            Schema::table('uploaded_documents', function (Blueprint $table) {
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
