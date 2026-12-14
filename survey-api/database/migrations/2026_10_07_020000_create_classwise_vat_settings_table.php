<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('classwise_vat_settings')) {
            Schema::table('classwise_vat_settings', function (Blueprint $table) {
                $table->unique(['fiscal_year', 'department_id', 'product_id'], 'classwise_vat_scope_unique');
            });
            return;
        }

        Schema::create('classwise_vat_settings', function (Blueprint $table) {
            $table->id();
            $table->string('fiscal_year', 20);
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->decimal('vat_percentage', 5, 2)->default(0);
            $table->boolean('is_default')->default(true);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['fiscal_year', 'department_id', 'product_id'], 'classwise_vat_scope_unique');
        });
    }

    public function down(): void { Schema::dropIfExists('classwise_vat_settings'); }
};
