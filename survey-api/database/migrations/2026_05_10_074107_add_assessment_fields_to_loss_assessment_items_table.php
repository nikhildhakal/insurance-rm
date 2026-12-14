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
        Schema::table('loss_assessment_items', function (Blueprint $table) {
            $table->decimal('assessed_amount', 15, 2)->default(0)->after('claimed_amount');
            $table->decimal('depreciation_percentage', 5, 2)->default(0)->after('assessed_amount');
            $table->decimal('depreciation_amount', 15, 2)->default(0)->after('depreciation_percentage');
            $table->decimal('salvage_percentage', 5, 2)->default(0)->after('depreciation_amount');
            $table->decimal('salvage_amount', 15, 2)->default(0)->after('salvage_percentage');
            $table->string('tax_type')->default('PAN')->after('salvage_amount'); // PAN or VAT (13%)
            $table->decimal('tax_amount', 15, 2)->default(0)->after('tax_type');
            $table->decimal('total_amount', 15, 2)->default(0)->after('tax_amount');
            $table->text('remarks')->nullable()->after('total_amount');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('loss_assessment_items', function (Blueprint $table) {
            $table->dropColumn([
                'assessed_amount',
                'depreciation_percentage',
                'depreciation_amount',
                'salvage_percentage',
                'salvage_amount',
                'tax_type',
                'tax_amount',
                'total_amount',
                'remarks'
            ]);
        });
    }
};
