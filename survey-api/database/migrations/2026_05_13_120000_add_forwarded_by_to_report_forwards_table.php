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
        Schema::table('report_forwards', function (Blueprint $table) {
            $table->foreignId('forwarded_by')
                ->nullable()
                ->after('client_id')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('report_forwards', function (Blueprint $table) {
            $table->dropConstrainedForeignId('forwarded_by');
        });
    }
};

