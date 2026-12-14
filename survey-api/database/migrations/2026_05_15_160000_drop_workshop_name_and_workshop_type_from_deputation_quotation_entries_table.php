<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('deputation_quotation_entries')) {
            Schema::table('deputation_quotation_entries', function (Blueprint $table) {
                if (Schema::hasColumn('deputation_quotation_entries', 'workshop_name')) {
                    $table->dropColumn('workshop_name');
                }

                if (Schema::hasColumn('deputation_quotation_entries', 'workshop_type')) {
                    $table->dropColumn('workshop_type');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('deputation_quotation_entries')) {
            Schema::table('deputation_quotation_entries', function (Blueprint $table) {
                if (! Schema::hasColumn('deputation_quotation_entries', 'workshop_name')) {
                    $table->string('workshop_name')->nullable()->after('claim_type');
                }

                if (! Schema::hasColumn('deputation_quotation_entries', 'workshop_type')) {
                    $table->enum('workshop_type', ['authorize', 'local'])->nullable()->after('amount');
                }
            });
        }
    }
};
