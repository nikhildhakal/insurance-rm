<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class DropAssignedSurveyorIdFromClaimsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('claims')) {
            return;
        }

        if (!Schema::hasColumn('claims', 'assigned_surveyor_id')) {
            return;
        }

        Schema::table('claims', function (Blueprint $table) {
            // Attempt to drop foreign key if it exists; ignore errors if not present.
            try {
                $table->dropForeign(['assigned_surveyor_id']);
            } catch (\Throwable $e) {
                // ignore
            }

            // Drop the column
            $table->dropColumn('assigned_surveyor_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (!Schema::hasTable('claims')) {
            return;
        }

        Schema::table('claims', function (Blueprint $table) {
            $table->unsignedBigInteger('assigned_surveyor_id')->nullable()->after('created_by');
            $table->foreign('assigned_surveyor_id')->references('id')->on('users')->onDelete('set null');
        });
    }
}
