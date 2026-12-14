<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('claim_policy_details', 'policy_id')) {
            return;
        }

        Schema::table('claim_policy_details', function (Blueprint $table) {
            $table->foreignId('policy_id')->nullable()->after('claim_id')->constrained('policies')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('claim_policy_details', function (Blueprint $table) {
            $table->dropConstrainedForeignId('policy_id');
        });
    }
};
