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
        Schema::table('deputation_quotations', function (Blueprint $table) {
            $table->decimal('total_invoiced_amount', 15, 2)->default(0)->after('total_quotation_amount_tp');
            $table->decimal('total_invoiced_amount_od', 15, 2)->default(0)->after('total_invoiced_amount');
            $table->decimal('total_invoiced_amount_tp', 15, 2)->default(0)->after('total_invoiced_amount_od');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('deputation_quotations', function (Blueprint $table) {
            $table->dropColumn(['total_invoiced_amount', 'total_invoiced_amount_od', 'total_invoiced_amount_tp']);
        });
    }
};
