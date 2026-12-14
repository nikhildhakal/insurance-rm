<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reinsurance_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->date('date')->nullable();
            $table->string('year')->nullable();
            $table->decimal('direct_cession_percentage', 10, 4)->nullable();
            $table->decimal('direct_cession_maximum_si_limit', 18, 2)->nullable();
            $table->decimal('retention', 18, 2)->nullable();
            $table->decimal('quota_share_percentage', 10, 4)->nullable();
            $table->decimal('quota_share_maximum_si_limit', 18, 2)->nullable();
            $table->decimal('surplus', 18, 2)->nullable();
            $table->decimal('total_treaty_limit', 18, 2)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reinsurance_settings');
    }
};
