<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // remove duplicate rows keeping the lowest id
        DB::statement('DELETE s1 FROM surveyor_limits s1 INNER JOIN surveyor_limits s2 WHERE s1.id > s2.id AND s1.user_id = s2.user_id AND s1.claim_type_id = s2.claim_type_id');

        Schema::table('surveyor_limits', function (Blueprint $table) {
            $table->unique(['user_id', 'claim_type_id'], 'surveyor_user_claim_unique');
        });
    }

    public function down(): void
    {
        Schema::table('surveyor_limits', function (Blueprint $table) {
            $table->dropUnique('surveyor_user_claim_unique');
        });
    }
};
