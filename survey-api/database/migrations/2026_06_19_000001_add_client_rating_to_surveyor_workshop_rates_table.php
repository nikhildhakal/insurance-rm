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
        Schema::table('surveyor_workshop_rates', function (Blueprint $table) {
            if (!Schema::hasColumn('surveyor_workshop_rates', 'client_id')) {
                $table->foreignId('client_id')->nullable()->after('claim_id')->constrained('clients')->nullOnDelete();
            }

            if (!Schema::hasColumn('surveyor_workshop_rates', 'client_remarks')) {
                $table->text('client_remarks')->nullable()->after('client_name');
            }

            if (!Schema::hasColumn('surveyor_workshop_rates', 'client_rating')) {
                $table->integer('client_rating')->nullable()->after('client_remarks');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('surveyor_workshop_rates', function (Blueprint $table) {
            if (Schema::hasColumn('surveyor_workshop_rates', 'client_rating')) {
                $table->dropColumn('client_rating');
            }

            if (Schema::hasColumn('surveyor_workshop_rates', 'client_remarks')) {
                $table->dropColumn('client_remarks');
            }

            if (Schema::hasColumn('surveyor_workshop_rates', 'client_id')) {
                $table->dropConstrainedForeignId('client_id');
            }
        });
    }
};
