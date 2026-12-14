<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('claims', function (Blueprint $table) {
            $table->string('claim_type_code', 10)->nullable()->after('claim_no');
            $table->string('department', 10)->nullable()->after('claim_type_code');
            $table->string('class_code', 10)->nullable()->after('department');
        });
    }

    public function down(): void
    {
        Schema::table('claims', function (Blueprint $table) {
            $table->dropColumn(['claim_type_code', 'department', 'class_code']);
        });
    }
};
