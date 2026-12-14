<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commission_tds_settings', function (Blueprint $table) {
            $table->id();
            $table->string('fiscal_year', 20)->nullable();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->decimal('commission_percentage', 5, 2)->nullable();
            $table->boolean('is_default')->nullable();
            $table->decimal('commission_tax_percentage', 5, 2)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['fiscal_year', 'department_id'], 'commission_tds_scope_unique');
        });
    }

    public function down(): void { Schema::dropIfExists('commission_tds_settings'); }
};
