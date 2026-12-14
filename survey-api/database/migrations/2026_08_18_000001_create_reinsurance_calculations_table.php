<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reinsurance_calculations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->unsignedInteger('row_order');
            $table->string('section')->nullable();
            $table->boolean('is_total')->default(false);
            $table->boolean('is_remaining')->default(false);
            $table->string('ri_company')->nullable();
            $table->string('broker')->nullable();
            $table->decimal('share_percentage', 10, 4)->nullable();
            $table->decimal('sum_insured', 20, 4)->nullable();
            $table->decimal('premium', 20, 4)->nullable();
            $table->decimal('ri_commission_rate', 10, 4)->nullable();
            $table->decimal('ri_commission', 20, 4)->nullable();
            $table->decimal('tds_on_ri_commission', 20, 4)->nullable();
            $table->decimal('net_ri_commission', 20, 4)->nullable();
            $table->decimal('total_sum_insured', 20, 4)->nullable();
            $table->decimal('total_premium', 20, 4)->nullable();
            $table->timestamps();
            $table->unique(['department_id', 'product_id', 'row_order'], 'ri_calc_scope_order_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reinsurance_calculations');
    }
};
