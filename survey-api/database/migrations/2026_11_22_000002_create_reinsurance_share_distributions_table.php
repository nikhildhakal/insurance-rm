<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reinsurance_share_distributions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('reinsurance_companies')->cascadeOnDelete();
            $table->string('treaty_type')->nullable();
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('year', 20)->nullable();
            $table->string('type', 50)->nullable();
            $table->decimal('share_percent', 8, 4)->nullable();
            $table->decimal('commission_percent', 8, 4)->nullable();
            $table->foreignId('broker_company_id')->nullable()->constrained('reinsurance_companies')->nullOnDelete();
            $table->string('distribution_type', 50)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reinsurance_share_distributions');
    }
};
