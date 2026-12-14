<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('policy_details') && ! Schema::hasTable('claim_policy_details')) {
            Schema::rename('policy_details', 'claim_policy_details');
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('claim_policy_details') && ! Schema::hasTable('policy_details')) {
            Schema::rename('claim_policy_details', 'policy_details');
        }
    }
};
