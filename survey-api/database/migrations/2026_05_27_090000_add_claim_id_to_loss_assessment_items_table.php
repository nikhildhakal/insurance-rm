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
        Schema::table('loss_assessment_items', function (Blueprint $table) {
            if (!Schema::hasColumn('loss_assessment_items', 'claim_id')) {
                $table->foreignId('claim_id')
                    ->nullable()
                    ->after('client_id')
                    ->constrained('claims')
                    ->cascadeOnDelete();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('loss_assessment_items', function (Blueprint $table) {
            if (Schema::hasColumn('loss_assessment_items', 'claim_id')) {
                $table->dropConstrainedForeignId('claim_id');
            }
        });
    }
};
