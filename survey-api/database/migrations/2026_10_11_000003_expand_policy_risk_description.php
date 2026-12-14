<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;



return new class extends Migration
{
    public function up(): void
    {
        Schema::table('policy_rate_rules', function (Blueprint $table) {
            $table->text('risk_description')->change();
        });
    }

    public function down(): void
    {
        Schema::table('policy_rate_rules', function (Blueprint $table) {
            $table->string('risk_description', 255)->change();
        });
    }
};
