<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Employee promotions: a dated record of each promotion an employee receives.
 *
 * There is no company_id because survey runs a single company.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promotions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('promotion_title', 100);
            $table->text('description')->nullable();
            $table->date('promotion_date');
            $table->timestamps();

            $table->index(['employee_id', 'promotion_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotions');
    }
};
