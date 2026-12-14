<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('policies', function (Blueprint $table) {
            $table->string('endorsement_type')->nullable()->after('policy_number');
            $table->string('policy_type')->default('fresh_policy')->after('policy_number');
            $table->string('document_type')->default('draft')->after('policy_number');
        });
    }

    public function down(): void
    {
        Schema::table('policies', function (Blueprint $table) {
            $table->dropColumn(['document_type', 'policy_type', 'endorsement_type']);
        });
    }
};
