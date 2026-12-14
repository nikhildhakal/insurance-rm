<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Only backfill if client_id still exists (production needs this, local doesn't)
        if (Schema::hasColumn('driver_licenses', 'client_id')) {
            DB::statement('
            UPDATE driver_licenses dl
            JOIN claims c ON c.client_id = dl.client_id
            SET dl.claim_id = c.id
            WHERE dl.claim_id IS NULL
        ');

            Schema::table('driver_licenses', function (Blueprint $table) {
                $foreignKeys = collect(Schema::getForeignKeys('driver_licenses'))
                    ->pluck('name')->toArray();

                if (in_array('driver_licenses_client_id_foreign', $foreignKeys)) {
                    $table->dropForeign(['client_id']);
                }

                $indexes = collect(Schema::getIndexes('driver_licenses'))
                    ->pluck('name')->toArray();

                if (in_array('driver_licenses_client_id_index', $indexes)) {
                    $table->dropIndex(['client_id']);
                }

                $table->dropColumn('client_id');
            });
        }
    }

    public function down(): void
    {
        Schema::table('driver_licenses', function (Blueprint $table) {
            $table->unsignedBigInteger('client_id')->nullable()->after('id');
            $table->foreign('client_id')->references('id')->on('clients')->onDelete('cascade');
            $table->index('client_id', 'driver_licenses_client_id_index');
        });
    }
};
