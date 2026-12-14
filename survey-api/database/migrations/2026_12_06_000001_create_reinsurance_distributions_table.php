<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reinsurance_distributions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('policy_id')->nullable()->constrained('policies')->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('year', 20)->nullable();
            $table->unsignedInteger('row_order')->nullable();
            $table->string('section')->nullable();
            $table->boolean('is_total')->nullable();
            $table->boolean('is_remaining')->nullable();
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
            $table->unique(['policy_id', 'year', 'row_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reinsurance_distributions');
    }
};
