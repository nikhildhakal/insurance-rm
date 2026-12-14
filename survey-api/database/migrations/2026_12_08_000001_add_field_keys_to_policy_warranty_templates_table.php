<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('policy_warranty_templates', function (Blueprint $table) {
            $table->json('field_keys')->nullable()->after('text');
        });
    }

    public function down(): void
    {
        Schema::table('policy_warranty_templates', function (Blueprint $table) {
            $table->dropColumn('field_keys');
        });
    }
};
