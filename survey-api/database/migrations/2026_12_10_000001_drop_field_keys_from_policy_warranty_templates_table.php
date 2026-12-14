<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Warranty templates now reference policy fields with @field_key inside their text instead.
return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasColumn('policy_warranty_templates', 'field_keys')) {
            Schema::table('policy_warranty_templates', function (Blueprint $table) {
                $table->dropColumn('field_keys');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('policy_warranty_templates', 'field_keys')) {
            Schema::table('policy_warranty_templates', function (Blueprint $table) {
                $table->json('field_keys')->nullable()->after('text');
            });
        }
    }
};
