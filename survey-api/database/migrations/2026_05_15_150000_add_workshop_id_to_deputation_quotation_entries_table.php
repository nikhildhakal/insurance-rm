<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('deputation_quotation_entries') && ! Schema::hasColumn('deputation_quotation_entries', 'workshop_id')) {
            Schema::table('deputation_quotation_entries', function (Blueprint $table) {
                $table->foreignId('workshop_id')
                    ->nullable()
                    ->after('claim_type')
                    ->constrained('workshops')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('deputation_quotation_entries', 'workshop_id')) {
            Schema::table('deputation_quotation_entries', function (Blueprint $table) {
                $table->dropConstrainedForeignId('workshop_id');
            });
        }
    }
};
