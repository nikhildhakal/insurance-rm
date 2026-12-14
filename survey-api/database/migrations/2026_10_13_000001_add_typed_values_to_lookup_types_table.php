<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lookup_types', function (Blueprint $table) {
            $table->string('value_type', 20)->default('select')->after('label');
            $table->text('fixed_value')->nullable()->after('value_type');
        });
    }

    public function down(): void
    {
        Schema::table('lookup_types', function (Blueprint $table) {
            $table->dropColumn(['value_type', 'fixed_value']);
        });
    }
};
