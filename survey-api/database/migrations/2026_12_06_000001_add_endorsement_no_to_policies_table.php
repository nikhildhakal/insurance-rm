<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('policies', fn (Blueprint $table) => $table->string('endorsement_no')->nullable()->unique()->after('policy_number'));
    }

    public function down(): void
    {
        Schema::table('policies', fn (Blueprint $table) => $table->dropColumn('endorsement_no'));
    }
};
