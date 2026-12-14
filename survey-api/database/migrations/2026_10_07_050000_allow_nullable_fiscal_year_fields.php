<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fiscal_years', function (Blueprint $table) {
            $table->string('fiscal_year', 20)->nullable()->change();
            $table->date('start_date')->nullable()->change();
            $table->date('end_date')->nullable()->change();
            $table->string('year_of_operation', 20)->nullable()->change();
            $table->string('report_year', 10)->nullable()->change();
            $table->boolean('is_default')->nullable()->default(null)->change();
            $table->string('start_date_bs', 20)->nullable()->after('start_date');
            $table->string('end_date_bs', 20)->nullable()->after('end_date');
        });
    }

    public function down(): void
    {
        Schema::table('fiscal_years', function (Blueprint $table) {
            $table->dropColumn(['start_date_bs', 'end_date_bs']);
        });
    }
};
