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
        Schema::table('claims', function (Blueprint $table) {
               $table->foreignId('policy_detail_id')
                  ->nullable()
                  ->after('client_id')
                  ->constrained('policy_details')
                  ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('claims', function (Blueprint $table) {
              $table->dropForeign(['policy_detail_id']);
            $table->dropColumn('policy_detail_id');
        });
    }
};
