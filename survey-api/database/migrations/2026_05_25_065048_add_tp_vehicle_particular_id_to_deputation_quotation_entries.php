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
        Schema::table('deputation_quotation_entries', function (Blueprint $table) {
            $table->foreignId('tp_vehicle_particular_id')->nullable()->constrained('vehicle_particulars')->nullOnDelete();
        });

        Schema::table('deputation_quotations', function (Blueprint $table) {
            $table->dropColumn([
                'total_quotation_amount',
                'total_quotation_amount_od',
                'total_quotation_amount_tp',
                'total_invoiced_amount',
                'total_invoiced_amount_od',
                'total_invoiced_amount_tp',
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('deputation_quotation_entries', function (Blueprint $table) {
            $table->dropForeign(['tp_vehicle_particular_id']);
            $table->dropColumn('tp_vehicle_particular_id');
        });

        Schema::table('deputation_quotations', function (Blueprint $table) {
            $table->decimal('total_quotation_amount', 15, 2)->default(0);
            $table->decimal('total_quotation_amount_od', 15, 2)->default(0);
            $table->decimal('total_quotation_amount_tp', 15, 2)->default(0);
            $table->decimal('total_invoiced_amount', 15, 2)->default(0);
            $table->decimal('total_invoiced_amount_od', 15, 2)->default(0);
            $table->decimal('total_invoiced_amount_tp', 15, 2)->default(0);
        });
    }
};
