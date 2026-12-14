<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('premium_collections', function (Blueprint $table) {
            $table->boolean('with_tax_invoice')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('premium_collections', function (Blueprint $table) {
            $table->dropColumn('with_tax_invoice');
        });
    }
};
